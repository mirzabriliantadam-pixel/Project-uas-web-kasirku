<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $category = $request->query('category');
        $status = $request->query('status');

        $products = Product::with('category')
            ->when($q !== '', fn ($query) => $query->where(function ($w) use ($q) {
                $w->where('name', 'like', "%{$q}%")->orWhere('sku', 'like', "%{$q}%");
            }))
            ->when($category, fn ($query) => $query->where('category_id', $category))
            ->when($status === 'out', fn ($query) => $query->where('stock', '<=', 0))
            ->when($status === 'low', fn ($query) => $query->where('stock', '>', 0)->whereColumn('stock', '<=', 'min_stock'))
            ->when($status === 'ok', fn ($query) => $query->whereColumn('stock', '>', 'min_stock'))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        $summary = Product::selectRaw(
            'COUNT(*) AS total,
             COALESCE(SUM(CASE WHEN stock <= 0 THEN 1 ELSE 0 END), 0) AS out_count,
             COALESCE(SUM(CASE WHEN stock > 0 AND stock <= min_stock THEN 1 ELSE 0 END), 0) AS low_count,
             COALESCE(SUM(stock * cost_price), 0) AS stock_value'
        )->first();

        return view('products.index', [
            'products' => $products,
            'categories' => Category::orderBy('sort_order')->orderBy('name')->get(),
            'summary' => $summary,
            'filters' => ['q' => $q, 'category' => $category, 'status' => $status],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('product', $this->rules() + [
            'stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'sku' => ['nullable', 'string', 'max:40', 'unique:products,sku'],
        ], [], $this->attributes());

        $image = $request->file('image');
        unset($data['image']);

        $data['sku'] = ($data['sku'] ?? null) ?: $this->generateSku();
        $data['is_active'] = $request->boolean('is_active');
        $data['is_featured'] = $request->boolean('is_featured');
        if ($image instanceof UploadedFile) {
            $data['image'] = $image->store('products', 'public');
        }

        $product = DB::transaction(function () use ($data) {
            $product = Product::create($data);
            if ($product->stock > 0) {
                StockMovement::record($product, 'in', $product->stock, 'Stok awal');
            }

            return $product;
        });

        ActivityLog::record('PRODUCT_CREATE', "{$product->name} ({$product->sku})");

        return back()->with('success', "Menu \"{$product->name}\" ditambahkan.");
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validateWithBag('product', $this->rules() + [
            'sku' => ['required', 'string', 'max:40', Rule::unique('products', 'sku')->ignore($product->id)],
        ], [], $this->attributes());

        $image = $request->file('image');
        unset($data['image']);

        $data['is_active'] = $request->boolean('is_active');
        $data['is_featured'] = $request->boolean('is_featured');

        if ($image instanceof UploadedFile) {
            $this->deleteImage($product->image);
            $data['image'] = $image->store('products', 'public');
        } elseif ($request->boolean('remove_image')) {
            $this->deleteImage($product->image);
            $data['image'] = null;
        }

        $product->update($data);

        ActivityLog::record('PRODUCT_UPDATE', "{$product->name} ({$product->sku})");

        return back()->with('success', "Menu \"{$product->name}\" diperbarui.");
    }

    public function destroy(Product $product): RedirectResponse
    {
        $name = $product->name;

        if ($product->movements()->where('type', 'sale')->exists()) {
            // Sudah pernah terjual: arsipkan agar riwayat tetap utuh, SKU dibebaskan.
            $product->update(['sku' => Str::limit($product->sku, 28, '').'#del'.$product->id, 'is_active' => false]);
            $product->delete();
        } else {
            $this->deleteImage($product->image);
            $product->forceDelete();
        }

        ActivityLog::record('PRODUCT_DELETE', $name);

        return back()->with('success', "Menu \"{$name}\" dihapus. Riwayat transaksi tetap tersimpan.");
    }

    /** Stok masuk / keluar / penyesuaian (stock opname). */
    public function adjust(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validateWithBag('stock', [
            'type' => ['required', 'in:in,out,adjust'],
            'qty' => ['required', 'integer', 'min:0', 'max:1000000'],
            'note' => ['nullable', 'string', 'max:200'],
        ], [], ['qty' => 'jumlah', 'note' => 'catatan']);

        if ($data['type'] !== 'adjust' && (int) $data['qty'] < 1) {
            throw ValidationException::withMessages(['qty' => 'Jumlah minimal 1.'])->errorBag('stock');
        }

        DB::transaction(function () use ($product, $data) {
            $p = Product::lockForUpdate()->findOrFail($product->id);
            $qty = (int) $data['qty'];

            $delta = match ($data['type']) {
                'in' => $qty,
                'out' => -$qty,
                'adjust' => $qty - $p->stock,
            };

            if ($p->stock + $delta < 0) {
                throw ValidationException::withMessages(['qty' => "Stok tidak cukup (tersisa {$p->stock})."])->errorBag('stock');
            }

            $p->update(['stock' => $p->stock + $delta]);
            StockMovement::record($p, $data['type'], $delta, $data['note'] ?? null);
            ActivityLog::record('STOCK_'.strtoupper($data['type']), "{$p->name}: ".($delta >= 0 ? '+' : '').$delta." → {$p->stock}");
        });

        return back()->with('success', "Stok \"{$product->name}\" diperbarui.");
    }

    /** Update cepat jumlah stok langsung dari tabel menu (admin). */
    public function quickStock(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validateWithBag('quickstock', [
            'stock' => ['required', 'integer', 'min:0', 'max:1000000'],
        ], [], ['stock' => 'stok']);

        DB::transaction(function () use ($product, $data) {
            $p = Product::lockForUpdate()->findOrFail($product->id);
            $new = (int) $data['stock'];
            $delta = $new - $p->stock;

            if ($delta !== 0) {
                $p->update(['stock' => $new]);
                StockMovement::record($p, 'adjust', $delta, 'Update cepat stok');
                ActivityLog::record('STOCK_QUICK', "{$p->name}: {$new}");
            }
        });

        return back()->with('success', "Stok \"{$product->name}\" diperbarui menjadi {$data['stock']}.");
    }

    /** Riwayat pergerakan stok. */
    public function movements(Request $request): View
    {
        $type = $request->query('type');
        $q = trim((string) $request->query('q', ''));

        $movements = StockMovement::with(['product', 'user'])
            ->when(array_key_exists((string) $type, StockMovement::TYPES), fn ($query) => $query->where('type', $type))
            ->when($q !== '', fn ($query) => $query->whereHas('product', fn ($p) => $p->withTrashed()->where('name', 'like', "%{$q}%")))
            ->latest('created_at')->latest('id')
            ->paginate(20)->withQueryString();

        return view('products.movements', [
            'movements' => $movements,
            'types' => StockMovement::TYPES,
            'filters' => ['type' => $type, 'q' => $q],
        ]);
    }

    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'cost_price' => ['required', 'integer', 'min:0', 'max:100000000'],
            'price' => ['required', 'integer', 'min:0', 'max:100000000'],
            'min_stock' => ['required', 'integer', 'min:0', 'max:100000'],
            'unit' => ['required', 'string', 'max:16'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    private function attributes(): array
    {
        return [
            'name' => 'nama menu', 'description' => 'deskripsi', 'category_id' => 'kategori',
            'cost_price' => 'harga modal', 'price' => 'harga jual', 'min_stock' => 'batas stok menipis',
            'unit' => 'satuan', 'stock' => 'stok awal', 'sku' => 'SKU', 'image' => 'foto menu',
        ];
    }

    private function deleteImage(?string $path): void
    {
        if ($path && ! Str::startsWith($path, ['http://', 'https://', '/']) && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    private function generateSku(): string
    {
        do {
            $sku = 'PRD-'.Str::upper(Str::random(5));
        } while (Product::withTrashed()->where('sku', $sku)->exists());

        return $sku;
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Fakultas;
use App\Models\Prodi;
use App\Models\TiketPengujian;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class AdminFakultasProdiController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'admin'])->except(['getProdiByFakultas']);
    }

    /**
     * PBI-03 (UC-04): Tampilkan halaman kelola Master Data Fakultas & Program Studi.
     */
    public function index(Request $request)
    {
        if (Schema::hasTable('fakultas')) {
            Fakultas::seedDefaultData();
        }

        $searchFakultas = trim((string) $request->query('search_fakultas', ''));
        $searchProdi    = trim((string) $request->query('search_prodi', ''));
        $filterFakultas = $request->query('filter_fakultas_id', '');

        $fakultas = $this->paginateFakultas($searchFakultas);
        $prodi = $this->paginateProdi($searchProdi, $filterFakultas);

        $totalFakultas = Fakultas::count();
        $totalProdi    = Prodi::count();
        $allFakultas   = Fakultas::orderBy('nama_fakultas', 'asc')->get();

        return view('admin.master-fakultas-prodi', compact(
            'fakultas',
            'prodi',
            'totalFakultas',
            'totalProdi',
            'allFakultas',
            'searchFakultas',
            'searchProdi',
            'filterFakultas'
        ));
    }

    /**
     * Simpan data Fakultas baru.
     */
    public function storeFakultas(Request $request)
    {
        $payload = $this->validateFakultasPayload($request);
        $fakultas = Fakultas::create($payload);

        return $this->redirectToMaster(
            "Fakultas {$fakultas->nama_fakultas} ({$fakultas->kode_fakultas}) berhasil ditambahkan."
        );
    }

    /**
     * Perbarui data Fakultas.
     */
    public function updateFakultas(Request $request, Fakultas $fakultas)
    {
        $payload = $this->validateFakultasPayload($request, $fakultas->id);
        $fakultas->update($payload);

        return $this->redirectToMaster("Data Fakultas {$fakultas->nama_fakultas} berhasil diperbarui.");
    }

    /**
     * Hapus data Fakultas secara aman.
     */
    public function destroyFakultas(Fakultas $fakultas)
    {
        if ($error = $this->fakultasDeletionError($fakultas)) {
            return back()->withErrors(['fakultas' => $error]);
        }

        $namaFakultas = $fakultas->nama_fakultas;
        $fakultas->delete();

        return $this->redirectToMaster("Fakultas {$namaFakultas} berhasil dihapus dari master data.");
    }

    /**
     * Simpan data Program Studi baru.
     */
    public function storeProdi(Request $request)
    {
        $payload = $this->validateProdiPayload($request);
        $prodi = Prodi::create($payload);

        return $this->redirectToMaster("Program Studi {$prodi->nama_prodi} berhasil ditambahkan.");
    }

    /**
     * Perbarui data Program Studi.
     */
    public function updateProdi(Request $request, Prodi $prodi)
    {
        $payload = $this->validateProdiPayload($request);
        $prodi->update($payload);

        return $this->redirectToMaster("Program Studi {$prodi->nama_prodi} berhasil diperbarui.");
    }

    /**
     * Hapus data Program Studi secara aman.
     */
    public function destroyProdi(Prodi $prodi)
    {
        if ($error = $this->prodiDeletionError($prodi)) {
            return back()->withErrors(['prodi' => $error]);
        }

        $namaProdi = $prodi->nama_prodi;
        $prodi->delete();

        return $this->redirectToMaster("Program Studi {$namaProdi} berhasil dihapus dari master data.");
    }

    /**
     * Endpoint API JSON untuk mengambil daftar prodi dinamis berdasarkan Fakultas.
     */
    public function getProdiByFakultas(Request $request, $fakultasId = null)
    {
        $id = $fakultasId ?: $request->input('fakultas_id');
        if (empty($id)) {
            return response()->json(['ok' => false, 'prodis' => []]);
        }

        $fakultas = is_numeric($id)
            ? Fakultas::find($id)
            : Fakultas::where('nama_fakultas', $id)
                ->orWhere('kode_fakultas', $id)
                ->orWhere('nama_fakultas', 'like', "%{$id}%")
                ->first();

        if (!$fakultas) {
            return response()->json(['ok' => false, 'prodis' => []]);
        }

        return response()->json([
            'ok'            => true,
            'fakultas_id'   => $fakultas->id,
            'nama_fakultas' => $fakultas->nama_fakultas,
            'prodis'        => $fakultas->prodi()->orderBy('nama_prodi')->get(['id', 'kode_prodi', 'nama_prodi']),
        ]);
    }

    private function paginateFakultas(string $search)
    {
        $query = Fakultas::withCount('prodi');
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama_fakultas', 'like', "%{$search}%")
                    ->orWhere('kode_fakultas', 'like', "%{$search}%");
            });
        }

        return $query->orderBy('id', 'asc')
            ->paginate(10, ['*'], 'page_fakultas')
            ->withQueryString();
    }

    private function paginateProdi(string $search, $filterFakultas)
    {
        $query = Prodi::with('fakultas');
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama_prodi', 'like', "%{$search}%")
                    ->orWhere('kode_prodi', 'like', "%{$search}%");
            });
        }
        if (!empty($filterFakultas)) {
            $query->where('fakultas_id', $filterFakultas);
        }

        return $query->orderBy('fakultas_id', 'asc')
            ->orderBy('id', 'asc')
            ->paginate(10, ['*'], 'page_prodi')
            ->withQueryString();
    }

    private function validateFakultasPayload(Request $request, ?int $ignoreId = null): array
    {
        $kodeUnique = Rule::unique('fakultas', 'kode_fakultas');
        $namaUnique = Rule::unique('fakultas', 'nama_fakultas');
        if ($ignoreId !== null) {
            $kodeUnique = $kodeUnique->ignore($ignoreId);
            $namaUnique = $namaUnique->ignore($ignoreId);
        }

        $validated = $request->validate([
            'kode_fakultas' => ['required', 'string', 'max:30', $kodeUnique],
            'nama_fakultas' => ['required', 'string', 'max:150', $namaUnique],
        ], [
            'kode_fakultas.required' => 'Kode fakultas wajib diisi.',
            'kode_fakultas.unique'   => 'Kode fakultas sudah terdaftar dalam sistem.',
            'nama_fakultas.required' => 'Nama fakultas wajib diisi.',
            'nama_fakultas.unique'   => 'Nama fakultas sudah terdaftar dalam sistem.',
        ]);

        return [
            'kode_fakultas' => strtoupper(trim($validated['kode_fakultas'])),
            'nama_fakultas' => trim($validated['nama_fakultas']),
        ];
    }

    private function validateProdiPayload(Request $request): array
    {
        $validated = $request->validate([
            'fakultas_id' => ['required', 'exists:fakultas,id'],
            'kode_prodi'  => ['nullable', 'string', 'max:30'],
            'nama_prodi'  => ['required', 'string', 'max:150'],
        ], [
            'fakultas_id.required' => 'Fakultas induk wajib dipilih.',
            'fakultas_id.exists'   => 'Fakultas yang dipilih tidak valid.',
            'nama_prodi.required'  => 'Nama program studi wajib diisi.',
        ]);

        return [
            'fakultas_id' => $validated['fakultas_id'],
            'kode_prodi'  => !empty($validated['kode_prodi']) ? strtoupper(trim($validated['kode_prodi'])) : null,
            'nama_prodi'  => trim($validated['nama_prodi']),
        ];
    }

    private function fakultasDeletionError(Fakultas $fakultas): ?string
    {
        $jumlahProdi = $fakultas->prodi()->count();
        if ($jumlahProdi > 0) {
            return "Fakultas {$fakultas->nama_fakultas} tidak dapat dihapus karena masih menaungi {$jumlahProdi} program studi. Hapus atau pindahkan program studi terlebih dahulu.";
        }

        $identifiers = array_filter([$fakultas->id, $fakultas->nama_fakultas, $fakultas->kode_fakultas]);
        if (User::whereIn('fakultas_id', $identifiers)->exists()) {
            return "Fakultas {$fakultas->nama_fakultas} tidak dapat dihapus karena masih digunakan sebagai data profil akademik pengguna/pemohon.";
        }

        if (Schema::hasTable('tiket_pengujian')
            && TiketPengujian::whereIn('fakultas', array_filter([$fakultas->nama_fakultas, $fakultas->kode_fakultas]))->exists()
        ) {
            return "Fakultas {$fakultas->nama_fakultas} tidak dapat dihapus karena tercatat dalam riwayat pengujian sampel laboratorium.";
        }

        return null;
    }

    private function prodiDeletionError(Prodi $prodi): ?string
    {
        $identifiers = array_filter([$prodi->id, $prodi->nama_prodi, $prodi->kode_prodi]);
        if (User::whereIn('prodi_id', $identifiers)->exists()) {
            return "Program Studi {$prodi->nama_prodi} tidak dapat dihapus karena masih digunakan sebagai data profil akademik pengguna/pemohon.";
        }

        if (Schema::hasTable('tiket_pengujian')
            && TiketPengujian::whereIn('prodi', array_filter([$prodi->nama_prodi, $prodi->kode_prodi]))->exists()
        ) {
            return "Program Studi {$prodi->nama_prodi} tidak dapat dihapus karena tercatat dalam riwayat pengujian sampel laboratorium.";
        }

        return null;
    }

    private function redirectToMaster(string $message)
    {
        return redirect()
            ->route('admin.master.fakultas-prodi.index')
            ->with('status', $message);
    }
}

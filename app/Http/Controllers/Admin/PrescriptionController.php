<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Prescription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PrescriptionController extends Controller
{
    public function __construct()
    {
        // Super admin only: other staff must not see medical documents.
        $this->middleware(function ($request, $next) {
            abort_unless(Prescription::isSuperAdmin(Auth::user()), 403);
            return $next($request);
        });
    }

    public function index(Request $request)
    {
        $search = trim((string) $request->search);
        $status = $request->status;

        $prescriptions = Prescription::with('user', 'seller.shop')
            ->when(isset(Prescription::STATUSES[$status]), fn ($query) => $query->where('status', $status))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('id', $search)
                        ->orWhere('patient_name', 'like', "%{$search}%")
                        ->orWhere('contact_number', 'like', "%{$search}%")
                        ->orWhereHas('seller.shop', fn ($shop) => $shop->where('name', 'like', "%{$search}%"));
                });
            })
            ->latest('id')->paginate(15)->withQueryString();

        return view('backend.prescription.index', compact('prescriptions', 'search', 'status'));
    }

    public function show($id)
    {
        $prescription = Prescription::with('user', 'seller.shop')->findOrFail($id);

        return view('backend.prescription.show', compact('prescription'));
    }

    public function destroy($id)
    {
        $prescription = Prescription::findOrFail($id);

        Prescription::disk()->deleteDirectory((string) $prescription->id);
        $prescription->delete();

        flash(translate('Prescription deleted'))->success();

        return redirect()->route('admin.prescriptions.index');
    }
}

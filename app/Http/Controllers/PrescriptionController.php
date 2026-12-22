<?php

namespace App\Http\Controllers;

use App\Models\Prescription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PrescriptionController extends Controller
{
    public function index()
    {
        // Brings a guest back here after signing in.
        if (!Auth::check()) {
            session(['link' => url()->current()]);
        }

        $shops = Prescription::eligibleShops()->orderBy('name')->get();

        return view('frontend.upload_prescription', compact('shops'));
    }

    public function save(Request $request)
    {
        $data = $request->validate([
            'patient_name' => 'required|string|max:200',
            'patient_age' => 'required|integer|min:0|max:130',
            'contact_number' => 'required|string|max:50',
            'gender' => 'required|in:male,female',
            'address' => 'required|string|max:1000',
            'allergies' => 'nullable|string|max:2000',
            'substitutes' => 'required|in:yes,no',
            'duration' => ['required', Rule::in(array_keys(Prescription::DURATIONS))],
            'delivery_method' => ['required', Rule::in(array_keys(Prescription::DELIVERY_METHODS))],
            'seller_id' => ['required', Rule::in(Prescription::eligibleShops()->pluck('user_id')->all())],
            'prescription' => 'required|array|max:' . Prescription::MAX_FILES,
            'prescription.*' => 'file|mimes:jpg,jpeg,png,pdf|max:' . Prescription::MAX_KB,
        ], [
            'patient_age.max' => translate('Patient age cannot be greater than 130.'),
            'patient_age.min' => translate('Patient age must be a positive number.'),
            'seller_id.in' => translate('Please choose a pharmacy from the list.'),
            'prescription.required' => translate('Please attach your prescription.'),
            'prescription.max' => translate('You can upload up to 5 files.'),
            'prescription.*.mimes' => translate('Only JPG, PNG and PDF files are accepted.'),
            'prescription.*.max' => translate('Each file must be 3 MB or smaller.'),
            'prescription.*.uploaded' => translate('Each file must be 3 MB or smaller.'),
        ]);

        unset($data['prescription']);
        $prescription = Prescription::create($data + ['user_id' => Auth::id(), 'status' => 'new', 'files' => []]);

        $files = [];
        try {
            foreach ($request->file('prescription') as $file) {
                $path = Prescription::disk()->putFileAs($prescription->id, $file, Str::random(40) . '.' . $file->extension());
                if (!$path) {
                    throw new \RuntimeException('Could not store a prescription file.');
                }
                $files[] = $path;
            }
            $prescription->update(['files' => $files, 'prescription' => $files[0]]);
        } catch (\Exception $e) {
            // Never leave a prescription without its documents.
            report($e);
            Prescription::disk()->deleteDirectory((string) $prescription->id);
            $prescription->delete();
            flash(translate('Your files could not be saved. Please try again.'))->error();

            return back()->withInput();
        }

        Prescription::notify(
            $prescription->seller,
            translate('New prescription received'),
            translate('You have received a new prescription') . ' (#' . $prescription->id . '). ' . translate('Sign in to view it.'),
            route('seller.prescriptions.show', $prescription->id)
        );

        flash(translate('Your prescription was submitted'))->success();

        return redirect()->route('customer.prescriptions.index');
    }

    public function mine()
    {
        $prescriptions = Prescription::with('seller.shop')->where('user_id', Auth::id())->latest('id')->paginate(10);

        return view('frontend.user.customer.prescriptions', compact('prescriptions'));
    }

    /** The only way to read a prescription document. */
    public function file(Request $request, $id, $index)
    {
        $prescription = Prescription::find($id);

        // 404 rather than 403, so ids cannot be probed.
        abort_unless($prescription && $prescription->canBeViewedBy(Auth::user()), 404);

        $path = $prescription->files[$index] ?? null;
        abort_unless($path && Prescription::disk()->exists($path), 404);

        $name = 'prescription-' . $prescription->id . '-' . ($index + 1) . '.' . pathinfo($path, PATHINFO_EXTENSION);
        $headers = ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff'];
        $full = Prescription::disk()->path($path);

        return $request->boolean('download')
            ? response()->download($full, $name, $headers)
            : response()->file($full, $headers + ['Content-Disposition' => 'inline; filename="' . $name . '"']);
    }
}

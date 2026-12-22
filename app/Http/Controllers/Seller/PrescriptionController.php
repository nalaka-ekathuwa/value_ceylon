<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Prescription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class PrescriptionController extends Controller
{
    public function index()
    {
        $prescriptions = $this->own()->latest('id')->paginate(15);

        return view('seller.prescriptions.index', compact('prescriptions'));
    }

    public function show($id)
    {
        $prescription = $this->own()->findOrFail($id);

        if (!$prescription->seller_viewed_at) {
            $prescription->update(['seller_viewed_at' => now()]);
        }

        return view('seller.prescriptions.show', compact('prescription'));
    }

    public function update(Request $request, $id)
    {
        $prescription = $this->own()->findOrFail($id);

        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Prescription::STATUSES))],
            'seller_note' => 'nullable|string|max:2000',
        ]);

        $prescription->update($data);

        if ($prescription->wasChanged(['status', 'seller_note'])) {
            Prescription::notify(
                $prescription->user,
                translate('Your prescription was updated'),
                translate('The pharmacy has updated your prescription') . ' (#' . $prescription->id . '). ' . translate('Sign in to view it.'),
                route('customer.prescriptions.index')
            );
        }

        flash(translate('Prescription updated'))->success();

        return back();
    }

    /** A seller only ever reaches prescriptions sent to them. */
    private function own()
    {
        return Prescription::where('seller_id', Auth::id());
    }
}

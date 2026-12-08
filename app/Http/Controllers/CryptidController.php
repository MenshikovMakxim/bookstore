<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCryptidRequest;
use App\Http\Requests\UpdateCryptidRequest;
use App\Models\Cryptid;
use App\Services\CryptidService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CryptidController extends Controller
{
    public function __construct(private readonly CryptidService $service) {}

    public function index(): View
    {
        return view('cryptids.index', [
            'cryptids' => $this->service->recent(),
            'created' => session('created_cryptid'),
        ]);
    }

    public function store(StoreCryptidRequest $request): RedirectResponse
    {
        $cryptid = $this->service->create($request->validated());

        return redirect()
            ->route('cryptids.index')
            ->with('created_cryptid', $cryptid->toArray())
            ->with('status', __('ui.cryptids.flash.created'));
    }

    public function edit(Cryptid $cryptid): View
    {
        return view('cryptids.edit', ['cryptid' => $cryptid]);
    }

    public function update(UpdateCryptidRequest $request, Cryptid $cryptid): RedirectResponse
    {
        $this->service->update($cryptid, $request->validated());

        return redirect()
            ->route('cryptids.index')
            ->with('status', __('ui.cryptids.flash.updated'));
    }

    public function destroy(Cryptid $cryptid): RedirectResponse
    {
        $this->service->delete($cryptid);

        return redirect()
            ->route('cryptids.index')
            ->with('status', __('ui.cryptids.flash.deleted'));
    }
}

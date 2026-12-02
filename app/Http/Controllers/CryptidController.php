<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCryptidRequest;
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
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SetupController extends Controller
{
    /**
     * @return View|RedirectResponse
     */
    public function index()
    {
        abort_unless(config('sendportal-host.web_setup'), 404);
        try {
            if (User::exists()) {
                return redirect()->route('login');
            }
        } catch (Exception $e) {
            //
        }

        return view('setup.index');
    }
}

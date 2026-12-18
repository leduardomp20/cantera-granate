<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Helpers;
use App\Core\Session;
use App\Core\Validator;
use App\Models\ExchangeRate;

class RateController extends Controller
{
    public function index(): void
    {
        Auth::requireRole(['master', 'admin']);

        $this->render('admin/rates', [
            'title' => 'Tasa de Cambio del Día — Cantera Granate Carabobo FC',
            'activeMenu' => 'rates',
            'currentRate' => ExchangeRate::current(),
            'history' => ExchangeRate::history(50),
        ], 'admin');
    }

    public function store(): void
    {
        $user = Auth::requireRole(['master', 'admin'], $this->expectsJson());
        $this->requireCsrf($this->expectsJson());

        $input = $this->expectsJson() ? $this->jsonInput() : $_POST;
        $tasa = Validator::positiveDecimal($input['tasa_bs_usd'] ?? null, 0.01, 999999999);
        $fuente = Validator::requiredString($input['fuente'] ?? 'BCV / Oficial', 2, 80) ?? 'BCV / Oficial';

        if ($tasa === null) {
            if ($this->expectsJson()) {
                $this->json(['ok' => false, 'message' => 'Ingrese una tasa de cambio válida mayor a cero.'], 422);
            }
            Session::flash('error', 'Ingrese una tasa de cambio válida mayor a cero.');
            $this->redirect('/admin/tasas');
        }

        ExchangeRate::record($tasa, $fuente, $user['id']);

        if ($this->expectsJson()) {
            $this->json([
                'ok' => true,
                'message' => 'Tasa oficial actualizada a ' . number_format($tasa, 4, ',', '.') . ' Bs/USD.',
                'tasa_bs_usd' => $tasa,
                'tasa_formateada' => Helpers::formatBs($tasa),
            ]);
        }

        Session::flash('success', 'Tasa de cambio actualizada a ' . number_format($tasa, 4, ',', '.') . ' Bs/USD.');
        $this->redirect('/admin/tasas');
    }

    private function expectsJson(): bool
    {
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        return str_contains($accept, 'application/json') || str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json');
    }
}

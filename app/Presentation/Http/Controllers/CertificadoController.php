<?php

namespace App\Presentation\Http\Controllers;

use App\Business\Certificados\Exceptions\CertificateNotAvailable;
use App\Business\Certificados\UseCases\ManageCertificates;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** (+) CU25 Certificado de participación: emisión (estudiante) y verificación pública. */
final class CertificadoController
{
    public function __construct(private readonly ManageCertificates $certificates)
    {
    }

    /** El estudiante pide su certificado: se emite (o reutiliza) y se muestra. */
    public function emitir(int $courseId): RedirectResponse
    {
        try {
            $code = $this->certificates->issue((string) auth()->id(), (string) $courseId);
        } catch (CertificateNotAvailable $e) {
            return redirect()->route('estudiante.inscripciones')->with('error', $e->getMessage());
        }

        return redirect()->route('certificados.ver', ['codigo' => $code]);
    }

    /** Certificado imprimible; la misma página sirve para verificar su autenticidad. */
    public function ver(string $codigo): View
    {
        $certificado = $this->certificates->verify($codigo);
        abort_if($certificado === null, 404);

        return view('certificados.certificado', [
            'c' => $certificado,
            'urlVerificacion' => route('certificados.ver', ['codigo' => $certificado['code']]),
        ]);
    }

    /** Formulario público para verificar un código. */
    public function verificar(Request $request): View|RedirectResponse
    {
        $codigo = strtoupper(trim((string) $request->query('codigo', '')));
        if ($codigo === '') {
            return view('certificados.verificar', ['codigo' => '', 'noEncontrado' => false]);
        }

        if ($this->certificates->verify($codigo) !== null) {
            return redirect()->route('certificados.ver', ['codigo' => $codigo]);
        }

        return view('certificados.verificar', ['codigo' => $codigo, 'noEncontrado' => true]);
    }
}

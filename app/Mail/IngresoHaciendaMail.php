<?php

namespace App\Mail;

use App\Models\Tropa;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/** Aviso de ingreso de hacienda (reemplaza al mail de "Nueva Hacienda"). */
class IngresoHaciendaMail extends Mailable
{
    use Queueable, SerializesModels;

    public Tropa $tropa;

    public function __construct(Tropa $tropa)
    {
        $this->tropa = $tropa->load(['categoria', 'establecimiento', 'deposito', 'propietario']);
    }

    public function build()
    {
        $ingreso = $this->tropa->movimientos()->with(['vendedor', 'consignatario', 'user'])->orderBy('id')->first();

        return $this->subject('Ingreso de hacienda · Tropa ' . $this->tropa->codigo)
            ->markdown('emails.haciendas.ingreso', [
                'tropa' => $this->tropa,
                'ingreso' => $ingreso,
            ]);
    }
}

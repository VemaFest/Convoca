<?php

namespace App\Mail;

use App\Models\Inscripcion;
use App\Models\Organizacion;
use Illuminate\Mail\Attachment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** El correo con la entrada: el PDF del gafete con QR y el enlace de consulta. */
class GafeteConQr extends Mailable
{
    public function __construct(
        public Inscripcion $inscripcion,
        public Organizacion $organizacion,
        private string $pdf,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address'), $this->organizacion->nombre_organizacion),
            replyTo: filled($this->organizacion->correo_contacto) ? [new Address($this->organizacion->correo_contacto)] : [],
            subject: 'Tu entrada para '.$this->inscripcion->evento->nombre_evento,
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.gafete', with: [
            'enlace' => route('portal.consulta', [$this->organizacion->slug, $this->inscripcion->codigo_qr]),
        ]);
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [Attachment::fromData(fn (): string => $this->pdf, 'mi-entrada.pdf')->withMime('application/pdf')];
    }
}

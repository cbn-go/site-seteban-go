@php
    $whatsappE164 = preg_replace('/\D+/', '', (string) ($site['contato']['whatsapp_e164'] ?? '5562981631570'));
@endphp

<a href="{{ \Seteban\View\WhatsApp::url($whatsappE164) }}"
   target="_blank"
   rel="noopener noreferrer"
   class="btn-whatsapp-float"
   aria-label="Falar com a secretaria no WhatsApp (abre em nova aba)">
    <svg aria-hidden="true" class="h-7 w-7" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm5.3 14.1c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .2-3.3-.7-2.8-1.1-4.5-4-4.7-4.2-.1-.2-1.1-1.5-1.1-2.8s.7-2 1-2.3c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.8 2c.1.2.1.3 0 .5l-.4.6c-.2.2-.3.4-.1.7.2.3.8 1.3 1.7 2.1 1.2 1 2.1 1.3 2.4 1.5.3.1.5.1.7-.1l.9-1.1c.2-.3.4-.2.7-.1l1.9.9c.3.1.5.2.5.3.1.2.1.7-.1 1.3Z"/></svg>
</a>

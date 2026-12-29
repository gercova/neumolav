@if ($signer)
    <div style="margin-top: 15px; text-align: center; page-break-inside: avoid;">
        <img src="{{ $signer->signatureDataUri() }}" style="max-height: 65px; max-width: 200px;" alt="Firma Digital">
        <div style="width: 220px; border-top: 1px solid #333; margin: 0 auto 3px;"></div>
        <div style="font-size: 10px; line-height: 1.2;">
            <strong>Dr(a). {{ $signer->name }}</strong><br>
            <span>{{ $signer->specialty_name }}</span><br>
            <span>CMP: {{ $signer->cmp }} &nbsp;|&nbsp; RNE: {{ $signer->rne }}</span>
        </div>
    </div>
@endif

@if ($signer)
    <div style="margin-top: 15px; padding-bottom: 20px; text-align: center; page-break-inside: avoid;">
        @include('hcl.partials.signature-image', ['signature' => $signer->signatureImage()])
        <div style="width: 220px; border-top: 1px solid #333; margin: 0 auto 3px;"></div>
        <div style="font-size: 10px; line-height: 1.2;">
            <strong>{{ $signer->name }}</strong><br>
            <span>{{ $signer->specialty_name }}</span><br>
            <span>CMP: {{ $signer->cmp }} &nbsp;|&nbsp; RNE: {{ $signer->rne }}</span>
        </div>
    </div>
@endif

@php($journeyLabels = [__('Jadwal & konsol'), __('Bayar demo'), __('Konfirmasi admin'), __('Pantau rental')])
<nav class="rs-journey" aria-label="{{ __('Alur rental') }}"><ol>
@foreach($journeyLabels as $journeyIndex => $journeyLabel)
<li data-rs-journey-step="{{ $journeyIndex+1 }}" class="{{ $journeyStep > $journeyIndex+1 ? 'is-done' : '' }} {{ $journeyStep === $journeyIndex+1 ? 'is-current' : '' }}" @if($journeyStep === $journeyIndex+1) aria-current="step" @endif><span aria-hidden="true">{{ $journeyIndex+1 }}</span><b>{{ $journeyLabel }}</b></li>
@endforeach
</ol></nav>

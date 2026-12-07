@extends('beyond.layout')

@section('title', 'Subscribe')
@section('meta_description', 'Start a Beyond Cloud subscription as an individual or a company.')

@push('head')
<style>
    .step { display: none; text-align: left; }
    .step.on { display: block; }
    .step[data-step="1"] { text-align: center; }
    .subscribe-hero {
        position: relative;
        min-height: calc(100vh - 7.5rem);
        background-size: cover;
        background-position: center;
    }
    .subscribe-hero::before {
        content: "";
        position: absolute;
        inset: 0;
        background: linear-gradient(180deg, rgba(0, 20, 50, .45), rgba(0, 40, 85, .72));
    }
    .subscribe-panel {
        position: relative;
        background: rgba(0, 32, 72, .55);
        border: 1px solid rgba(212, 175, 55, .65);
        box-shadow: 0 18px 50px rgba(0, 0, 0, .28);
        backdrop-filter: blur(8px);
        color: #fff;
    }
    .subscribe-panel h1,
    .subscribe-panel h2,
    .subscribe-panel p,
    .subscribe-panel label,
    .subscribe-panel strong { color: #fff; }
    .subscribe-panel .form-error { color: #7f1d1d !important; background: #fff1f2 !important; border: 1px solid #fecdd3; }
    .subscribe-panel .hint { color: rgba(255,255,255,.88); }
    .subscribe-panel input,
    .subscribe-panel select {
        background: rgba(255,255,255,.96);
        color: #002855;
        border: 0;
        border-radius: 999px;
    }
    .back-step {
        display: inline-flex;
        margin-bottom: 0.75rem;
        background: transparent;
        color: #F5D76E;
        border: 0;
        font-weight: 700;
        padding: 0;
        cursor: pointer;
    }
    .subscribe-choice {
        min-height: 4.5rem;
        border-radius: 999px;
        font-weight: 800;
        font-size: 1.15rem;
    }
    .field-row {
        display: flex;
        align-items: center;
        gap: 0.85rem;
        margin-top: 0.85rem;
        text-align: left;
    }
    .field-row label {
        flex: 0 0 9.5rem;
        margin: 0;
        font-weight: 650;
        text-align: left;
    }
    .field-row input,
    .field-row select {
        flex: 1 1 auto;
        min-width: 0;
        margin: 0;
        width: auto;
    }
    @media (min-width: 640px) {
        .field-row input,
        .field-row select {
            flex: 0 1 auto;
            width: calc((100% - 10.35rem) * 0.55);
            max-width: calc((100% - 10.35rem) * 0.55);
        }
    }
    .phone-line { display: flex; gap: 12px; align-items: flex-end; }
    .phone-line .field-row { flex: 1 1 240px; margin-top: 0.85rem; }
    .phone-line .field-row label { flex: 0 0 auto; }
    .phone-line .field-row input,
    .phone-line .field-row select { width: 100%; max-width: none; flex: 1 1 auto; }
    .mai-qr { width: 220px; height: 220px; margin: 12px auto; background: #fff; border-radius: 16px; object-fit: contain; }
    @media (max-width: 700px) {
        .phone-line { flex-direction: column; align-items: stretch; }
    }
    .known-name {
        text-align: left;
        font-size: 1.25rem;
        font-weight: 800;
        color: #D4AF37;
        margin-top: 0.4rem;
    }
    .service-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 10px;
        margin-top: 10px;
    }
    .service-card {
        display: flex;
        gap: 8px;
        align-items: flex-start;
        border-radius: 14px;
        padding: 10px 12px;
        margin: 0;
        border: 2px solid transparent;
        color: #10233f;
        text-align: left;
    }
    .service-card strong,
    .service-card span { color: #10233f !important; }
    .service-card[data-service="SALES_INVOICES"] { background: #dbeafe; border-color: #1d4ed8; }
    .service-card[data-service="RENTALS"] { background: #ccfbf1; border-color: #0f766e; }
    .service-card[data-service="MESSAGING"] { background: #dcfce7; border-color: #15803d; }
    .service-card[data-service="QUOTATIONS"] { background: #fef3c7; border-color: #b45309; }
    .service-card[data-service="DIGITAL_INVITATIONS"] { background: #ede9fe; border-color: #6d28d9; }
    #price-summary { background: #fff; }
    #price-summary,
    #price-summary strong,
    #price-summary span,
    #price-summary p { color: #10233f !important; }
    .stage-rail {
        display: flex;
        flex-wrap: wrap;
        gap: 0.4rem;
        margin: 0 0 1.1rem;
        padding: 0;
        list-style: none;
        justify-content: center;
    }
    .stage-rail li {
        margin: 0;
        padding: 0.28rem 0.7rem;
        border-radius: 999px;
        border: 1px solid rgba(255,255,255,.35);
        color: rgba(255,255,255,.75);
        font-size: 0.78rem;
        font-weight: 700;
    }
    .stage-rail li.on {
        background: #D4AF37;
        border-color: #D4AF37;
        color: #002855;
    }
    .stage-rail li.done { border-color: #F5D76E; color: #F5D76E; }
    .stage-rail li.skip { opacity: .35; }
    .stage-rail.is-track {
        display: flex;
        flex-wrap: nowrap;
        justify-content: space-between;
        gap: 0;
        margin-bottom: 1.4rem;
    }
    .stage-rail.is-track li {
        flex: 1 1 0;
        position: relative;
        border: 0;
        border-radius: 0;
        background: transparent;
        color: rgba(255,255,255,.72);
        font-size: 0.68rem;
        padding: 1.7rem 0.1rem 0;
        text-align: center;
    }
    .stage-rail.is-track li::before {
        content: attr(data-n);
        position: absolute;
        top: 0;
        left: 50%;
        width: 1.35rem;
        height: 1.35rem;
        margin-left: -0.68rem;
        line-height: 1.2rem;
        border-radius: 999px;
        border: 2px solid rgba(255,255,255,.45);
        background: #072f6b;
        color: #fff;
        font-size: 0.72rem;
    }
    .stage-rail.is-track li::after {
        content: "";
        position: absolute;
        top: 0.62rem;
        left: calc(50% + 0.8rem);
        width: calc(100% - 1.6rem);
        height: 2px;
        background: rgba(255,255,255,.28);
    }
    .stage-rail.is-track li:last-child::after { display: none; }
    .stage-rail.is-track li.on,
    .stage-rail.is-track li.done { background: transparent; border: 0; color: #F5D76E; }
    .stage-rail.is-track li.on::before { background: #D4AF37; border-color: #D4AF37; color: #072f6b; }
    .stage-rail.is-track li.done::before { content: "✓"; background: #0b3f90; border-color: #F5D76E; color: #F5D76E; }
    .mai-top { display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.8rem; }
    .mai-brand { display: inline-flex; align-items: center; gap: 8px; font-weight: 800; color: #fff; }
    .mai-signin { border: 1px solid rgba(255,255,255,.35); color: #fff; border-radius: 999px; padding: 0.35rem 0.8rem; font-size: 0.85rem; font-weight: 700; }
    .mai-features { list-style: none; margin: 1rem 0 0; padding: 0; display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 0.55rem; text-align: center; position: relative; z-index: 1; }
    .mai-features li { text-align: center; background: rgba(255,255,255,.08); border: 1px solid rgba(212,175,55,.45); border-radius: 14px; }
    .mai-features li:nth-child(-n+3) { background: rgba(212,175,55,.16); }
    .mai-features button { display: block; width: 100%; background: transparent; border: 0; color: #F5D76E; font-weight: 800; padding: 0.85rem 0.45rem; cursor: pointer; }
    .install-android { display: block; width: 100%; margin-top: 0.75rem; background: #fff; color: #072f6b; border: 0; border-radius: 999px; font-weight: 800; padding: 0.65rem 1rem; cursor: pointer; text-align: center; position: relative; z-index: 1; }
    form.mai-shell .step[data-step="1"] > .flex {
        display: flex;
        flex-direction: column;
        align-items: stretch;
        gap: 0.75rem;
        margin-top: 1.25rem;
        position: relative;
        z-index: 2;
        clear: both;
    }
    form.mai-shell .step[data-step="1"] .subscribe-choice {
        width: 100%;
        min-height: 3.25rem;
        position: relative;
        margin: 0;
    }
    @media (max-width: 420px) {
        .mai-features { grid-template-columns: 1fr 1fr; }
    }
    #mai-detail { margin-top: 0.7rem; background: rgba(255,255,255,.08); border: 1px solid rgba(212,175,55,.45); border-radius: 14px; padding: 0.75rem 0.85rem; text-align: left; }
    #mai-detail p { margin: 0 0 0.45rem; color: #fff; }
    #mai-detail-close { background: transparent; border: 0; color: #F5D76E; font-weight: 800; cursor: pointer; padding: 0; }
    .country-picker { position: relative; }
    .country-dial { position: absolute; width: 1px; height: 1px; opacity: 0; pointer-events: none; }
    .country-list { position: absolute; z-index: 30; left: 0; right: 0; max-height: 220px; overflow: auto; border-radius: 16px; background: #fff; text-align: left; margin-top: 6px; box-shadow: 0 16px 40px rgba(0,0,0,.28); }
    .country-item { display: block; width: 100%; text-align: left; background: #fff; color: #10233f; border: 0; border-bottom: 1px solid #e8eef6; padding: 0.65rem 0.9rem; cursor: pointer; font-weight: 700; }
    .country-item:hover, .country-item.is-on { background: #e8f0ff; }
    .country-chosen { color: #F5D76E; font-weight: 700; margin: 0.35rem 0; }
    .pay-grid { display: flex; flex-wrap: wrap; gap: 0.5rem; }
    .pay-card { display: flex; align-items: center; gap: 0.45rem; background: rgba(255,255,255,.08); color: #fff !important; border: 1px solid rgba(212,175,55,.75); border-radius: 14px; padding: 0.7rem 0.85rem; font-weight: 700; cursor: pointer; }
    .subscribe-panel label.pay-card,
    .subscribe-panel label.pay-card strong,
    .subscribe-panel label.pay-card span { color: #fff !important; }
    .pay-card strong { color: #F5D76E !important; }
    .pay-card:has(input:checked) { background: rgba(212,175,55,.2); border-color: #F5D76E; }
    form.mai-shell { max-width: 460px; margin-left: auto; margin-right: auto; background: linear-gradient(165deg, rgba(8,32,78,.96), rgba(4,16,42,.94)); border-radius: 28px; }
    .mai-shell .field-row { display: block; }
    .mai-shell .field-row label { display: block; margin: 0 0 0.35rem; }
    .mai-shell .field-row input,
    .mai-shell .field-row select { width: 100% !important; max-width: none !important; flex: none; border-radius: 999px; min-height: 48px; background: #fff; color: #10233f; }
    .mai-shell .field-row select.country-dial { width: 1px !important; min-height: 0 !important; height: 1px !important; padding: 0 !important; border: 0 !important; position: absolute; }
    .mai-shell .step[data-step="2"] .back-step, .mai-shell .step[data-step="4"] .back-step { display: none; }
    .mai-shell .step button.bg-brand-gold { width: 100%; border-radius: 999px; }
    .mai-shell .step h2 { font-size: 1.7rem; line-height: 1.2; }
    .country-name { color: #F5D76E; font-weight: 800; margin: 0.45rem 0 0; }
    .duration-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 0.8rem; }
    .duration-card { display: block; text-align: left; background: rgba(255,255,255,.06); border: 1px solid rgba(212,175,55,.55); border-radius: 16px; padding: 0.75rem 0.8rem; cursor: pointer; }
    .subscribe-panel label.duration-card,
    .subscribe-panel label.duration-card strong,
    .subscribe-panel label.duration-card span { color: #fff !important; }
    .duration-card strong { display: block; color: #F5D76E !important; }
    .duration-card:has(input:checked) { background: rgba(212,175,55,.18); border-color: #F5D76E; }
    .mai-shell #price-summary, .mai-shell .service-grid { display: none !important; }
    .mai-shell .is-off { display: none !important; }
    .mai-shell .plan-summary { text-align: left; border: 1px solid rgba(212,175,55,.55); border-radius: 16px; padding: 0.85rem 1rem; margin-top: 1rem; }
    .mai-shell .plan-summary strong { display: block; margin-bottom: 0.45rem; color: #fff; }
    .mai-shell .plan-summary div { display: flex; justify-content: space-between; gap: 1rem; margin-top: 0.3rem; }
    .mai-shell .pay-card { border-radius: 999px; border: 1px solid rgba(212,175,55,.9); background: rgba(8,24,64,.45); }
    .mai-shell .pay-card:has(input:checked) { background: rgba(212,175,55,.28); border-color: #F5D76E; box-shadow: 0 0 0 1px #F5D76E; }
    .otp-boxes { display: flex; gap: 8px; justify-content: space-between; margin-top: 0.6rem; }
    .otp-boxes input { width: 44px; height: 52px; text-align: center; font-size: 1.25rem; border-radius: 12px !important; padding: 0 !important; }
    .signature-prompt,
    .signature-done {
        text-align: left;
        border-radius: 14px;
        padding: 14px 16px;
    }
    .signature-prompt { background: #fef9c3; border: 2px solid #facc15; color: #713f12; }
    .signature-prompt strong,
    .signature-prompt p { color: #713f12 !important; }
    .signature-done { background: #ecfdf3; border: 2px solid #86efac; color: #14532d; }
    .signature-done strong { color: #14532d !important; }
    .signature-done img {
        display: block;
        max-width: 280px;
        background: #fff;
        border-radius: 8px;
        margin-top: 8px;
    }
    .signature-add {
        background: #fff;
        color: #a16207;
        border: 2px solid #ca8a04;
        border-radius: 10px;
        font-weight: 700;
        padding: 0.45rem 0.8rem;
        cursor: pointer;
    }
    #signature-modal {
        position: fixed;
        inset: 0;
        z-index: 80;
        display: flex;
        align-items: center;
        justify-content: center;
        background: rgba(0, 16, 40, .62);
        padding: 16px;
    }
    #signature-modal[hidden] { display: none; }
    .signature-dialog {
        width: min(520px, 100%);
        background: #fff;
        color: #10233f;
        border-radius: 16px;
        padding: 16px;
        text-align: left;
    }
    .signature-dialog h3 { margin: 0 0 8px; color: #10233f; }
    #signature-pad {
        width: 100%;
        height: 160px;
        background: #fff;
        border: 2px dashed #D4AF37;
        border-radius: 12px;
        touch-action: none;
        cursor: crosshair;
    }
</style>
@endpush

@if(($selected ?? '') === 'MESSAGING')
@push('head')
@include('cloud.portal.mai_install_head')
@endpush
@endif

@section('content')
<section class="subscribe-hero py-10 sm:py-16" style="background-image:url('{{ \App\Support\SiteContent::image('home.hero_image', '/branding/beyond-hero.png') }}');">
    <div class="relative z-10 max-w-5xl mx-auto px-4">
        @if(session('not_permitted'))
            <p class="form-error mb-4 rounded-xl px-4 py-3">{{ session('not_permitted') }}</p>
        @endif
        @if(empty($onboardingOpen))
            <div class="subscribe-panel rounded-3xl p-6 text-center">
                <h1 class="text-3xl font-bold">Subscribe</h1>
                <p class="mt-3">Company signup is not open yet. The subscriptions page stays available.</p>
            </div>
        @else
        <p class="text-center text-white drop-shadow mb-4">{{ $welcome }}</p>
        @if($errors->any())
            <p class="form-error mb-4 rounded-xl px-4 py-3">{{ $errors->first() }}</p>
        @endif
        <form method="POST" action="{{ route('cloud.register.submit') }}" id="build-company" class="subscribe-panel rounded-3xl p-5 sm:p-8 text-center {{ ($selected ?? '') === 'MESSAGING' ? 'mai-shell' : '' }}" @if(($selected ?? '') === 'MESSAGING') data-mai="1" @endif>
            @csrf
            <input type="hidden" name="onboard_token" value="{{ $onboardToken }}">
            <input type="hidden" name="account_kind" id="account-kind" value="{{ old('account_kind', 'company') }}">
            <input type="hidden" name="mai_plan" id="mai-plan" value="trial">
            @if(($selected ?? '') === 'MESSAGING')
                <input type="hidden" name="mai" value="1">
                <div class="mai-top">
                    <span class="mai-brand"><img src="{{ asset('branding/mbole-ai.png') }}" alt="" width="28" height="32" style="width:28px;height:32px;object-fit:contain"> Whats MAI</span>
                    <a class="mai-signin" href="{{ url('/login?mai=1') }}">Sign in</a>
                </div>
            @endif
            @if(!empty($validationToken))
                <input type="hidden" name="validation_token" value="{{ $validationToken }}">
            @endif

            <ol class="stage-rail {{ ($selected ?? '') === 'MESSAGING' ? 'is-track' : '' }}" id="stage-rail">
                @if(($selected ?? '') === 'MESSAGING')
                    <li data-stage="1" data-n="1" class="on">Subscribe</li>
                    <li data-stage="8" data-n="2">Link</li>
                @else
                    <li data-stage="1" class="on">Type</li>
                    <li data-stage="2">Phone</li>
                    <li data-stage="3">Code</li>
                    <li data-stage="4">Name</li>
                    <li data-stage="6">Company</li>
                    <li data-stage="7">Services</li>
                @endif
            </ol>

            <section class="step on" data-step="1">
                @if(($selected ?? '') === 'MESSAGING')
                    <img src="{{ asset('branding/mbole-ai.png') }}" alt="" width="92" height="104" class="mx-auto" style="width:92px;height:104px;object-fit:contain">
                    <h1 class="text-3xl sm:text-4xl font-bold drop-shadow">Whats MAI</h1>
                    @include('cloud.portal.mai_features')
                @else
                    <h1 class="text-3xl sm:text-4xl font-bold drop-shadow">Subscribe</h1>
                    <p class="hint mt-2">Build your own company. Choose Individual or Company.</p>
                @endif
                <div class="flex flex-col sm:flex-row items-stretch justify-center gap-3 mt-6">
                    <button type="button" id="pick-personal" class="subscribe-choice bg-brand-gold hover:bg-[#b5952f] text-brand-blue px-7 shadow-[0_0_15px_rgba(212,175,55,0.45)]">{{ ($selected ?? '') === 'MESSAGING' ? 'Start free trial' : 'Individual' }}</button>
                    <button type="button" id="pick-company" class="subscribe-choice bg-white/15 hover:bg-white/25 border border-brand-gold text-brand-gold px-7">{{ ($selected ?? '') === 'MESSAGING' ? 'Paid account' : 'Company' }}</button>
                </div>
                @if(($selected ?? '') === 'MESSAGING')
                    <button type="button" id="install-app" class="install-android" data-mai-install data-note="install-note">Install on Android</button>
                    <p class="hint" id="install-note" hidden></p>
                @endif
            </section>

            <section class="step" data-step="2">
                <button type="button" class="back-step" data-back="1">Back</button>
                <h2 class="text-xl font-bold">{{ ($selected ?? '') === 'MESSAGING' ? 'Enter your phone number' : 'Phone number' }}</h2>
                <p class="hint mt-1">A verification code is sent on WhatsApp before any service is shown. That code only signs you in. It does not connect WhatsApp.</p>
                <div class="{{ ($selected ?? '') === 'MESSAGING' ? 'phone-line' : '' }}">
                <div class="field-row">
                    <label for="country-search">Country</label>
                    @if(($selected ?? '') === 'MESSAGING')
                        <div class="country-picker">
                            <input id="country-search" type="search" placeholder="Search a country" autocomplete="off" value="Cameroon (+237)">
                            <select name="dial" id="dial" class="country-dial" tabindex="-1" aria-hidden="true">
                                @foreach(\App\Support\CountryDialCodes::all() as $label)
                                    @php
                                        $dialCode = preg_replace('/\D+/', '', $label);
                                        $countryName = trim(preg_replace('/\(\+\d+\)/', '', $label));
                                    @endphp
                                    <option value="{{ $dialCode }}" data-name="{{ $countryName }}" {{ old('dial', '237') === $dialCode ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                            <div id="country-list" class="country-list" hidden>
                                @foreach(\App\Support\CountryDialCodes::all() as $label)
                                    @php $dialCode = preg_replace('/\D+/', '', $label); @endphp
                                    <button type="button" class="country-item{{ $dialCode === old('dial', '237') ? ' is-on' : '' }}" data-dial="{{ $dialCode }}">{{ $label }}</button>
                                @endforeach
                            </div>
                        </div>
                    @else
                        <select name="dial" id="dial">
                            <option value="237" {{ old('dial', '237') === '237' ? 'selected' : '' }}>+237 Cameroon</option>
                            <option value="250" {{ old('dial') === '250' ? 'selected' : '' }}>+250 Rwanda</option>
                        </select>
                    @endif
                </div>
                <div class="field-row">
                    <label for="phone">Phone number</label>
                    <input class="px-4 py-2" name="phone" id="phone" value="{{ old('phone') }}" autocomplete="tel" inputmode="tel" data-wa-phone="local">
                </div>
                </div>
                @if(($selected ?? '') === 'MESSAGING')
                    <button type="button" id="mai-to-link" class="mt-4 bg-brand-gold text-brand-blue font-bold rounded-full px-5 py-2.5">Continue</button>
                    <p class="hint mt-3">Next you link WhatsApp on this phone. A website code cannot open WhatsApp.</p>
                @else
                    <button type="button" id="send-code" class="mt-4 bg-brand-gold text-brand-blue font-bold rounded-full px-5 py-2.5">Send WhatsApp code</button>
                @endif
                <p class="form-error mt-3 rounded-xl px-3 py-2" id="send-error" hidden></p>
            </section>
            @if(($selected ?? '') === 'MESSAGING')
            <section class="step" data-step="8">
                <button type="button" class="back-step" data-back="1">Back</button>
                <h2 class="text-xl font-bold">Link WhatsApp</h2>
                <p class="hint mt-1">Enter this phone’s number for a code, or scan a QR from another screen. The code lasts 60 seconds.</p>
                <div class="flex flex-col gap-3 mt-4">
                    <button type="button" id="mai-use-code" class="subscribe-choice bg-brand-gold text-brand-blue">Link with phone number</button>
                    <button type="button" id="mai-use-qr" class="subscribe-choice bg-white/15 border border-brand-gold text-brand-gold">Scan QR code</button>
                </div>
                <div id="mai-code-box" hidden>
                    <p class="hint mt-3">In WhatsApp, open Linked devices, choose Link with phone number, enter the code, then come back.</p>
                    <div class="field-row">
                        <label for="mai-link-phone">WhatsApp number</label>
                        <input class="px-4 py-2" id="mai-link-phone" inputmode="tel" autocomplete="tel" placeholder="2376xxxxxxxx or full number">
                    </div>
                    <button type="button" id="mai-code-go" class="mt-3 bg-brand-gold text-brand-blue font-bold rounded-full px-5 py-2.5">Create link code</button>
                    <p class="known-name" id="mai-pair" hidden></p>
                    <button type="button" id="mai-copy" class="mt-2 bg-white/15 border border-brand-gold text-brand-gold font-bold rounded-full px-5 py-2.5" hidden>Copy code</button>
                </div>
                <img id="mai-qr" class="mai-qr" alt="WhatsApp QR code" hidden>
                <p class="hint" id="mai-qr-wait" hidden>Preparing the QR code.</p>
                <p class="hint" id="mai-qr-timer" hidden></p>
                <button type="button" id="mai-qr-refresh" class="mt-3 bg-white/15 border border-brand-gold text-brand-gold font-bold rounded-full px-5 py-2.5" hidden>Refresh QR code</button>
                <p class="form-error mt-3 rounded-xl px-3 py-2" id="mai-qr-error" hidden></p>
            </section>
            @endif

            <section class="step" data-step="3" @if(($selected ?? '') === 'MESSAGING') hidden @endif>
                <button type="button" class="back-step" data-back="2">Back</button>
                <h2 class="text-xl font-bold">Verification code</h2>
                <p class="hint mt-1">Enter the 6-digit code sent to your WhatsApp.</p>
                <div class="field-row">
                    <label for="otp-code">Code</label>
                    <input class="px-4 py-2" id="otp-code" inputmode="numeric" autocomplete="one-time-code">
                </div>
                <button type="button" id="check-code" class="mt-4 bg-brand-gold text-brand-blue font-bold rounded-full px-5 py-2.5">Verify and continue</button>
                <p class="hint mt-3" id="resend-wait">You can resend the code.</p>
                <button type="button" id="resend-code" class="mt-2 bg-white/15 border border-brand-gold text-brand-gold font-bold rounded-full px-5 py-2.5">Resend code</button>
                <p class="form-error mt-3 rounded-xl px-3 py-2" id="code-error" hidden></p>
            </section>

            <section class="step" data-step="4">
                <button type="button" class="back-step" data-back="3">Back</button>
                <h2 class="text-xl font-bold" id="name-title">{{ ($selected ?? '') === 'MESSAGING' ? 'What should we call you?' : 'Your name' }}</h2>
                <p class="hint mt-2" id="name-note">{{ ($selected ?? '') === 'MESSAGING' ? "Enter the name you'd like to use on Whats MAI." : '' }}</p>
                <div class="field-row">
                    <label for="full-name">Name</label>
                    <input class="px-4 py-2" name="full_name" id="full-name" value="{{ old('full_name', trim(old('first_name').' '.old('last_name'))) }}" autocomplete="name">
                </div>
                <input type="hidden" name="first_name" id="first-name" value="{{ old('first_name') }}">
                <input type="hidden" name="last_name" id="last-name" value="{{ old('last_name') }}">
                <button type="button" id="after-name" class="mt-4 bg-brand-gold text-brand-blue font-bold rounded-full px-5 py-2.5">Continue</button>
            </section>

            <section class="step" data-step="6">
                <button type="button" class="back-step" data-back="4">Back</button>
                <h2 class="text-xl font-bold">Company</h2>
                <p class="hint mt-1">The name and phone already entered are used for this company.</p>
                <p class="known-name" id="company-known"></p>
                <input type="hidden" name="company_name" id="company-name" value="{{ old('company_name') }}">
                <input type="hidden" name="company_phone" id="company-phone" value="{{ old('company_phone') }}">
                <input type="hidden" name="company_email" id="company-email" value="{{ old('company_email') }}">
                <div class="field-row">
                    <label for="country">Country</label>
                    <input class="px-4 py-2" name="country" id="country" value="{{ old('country') }}" maxlength="64">
                </div>
                <div class="field-row">
                    <label for="city">City</label>
                    <input class="px-4 py-2" name="city" id="city" value="{{ old('city') }}">
                </div>
                <div class="field-row">
                    <label for="address">Address</label>
                    <input class="px-4 py-2" name="address" id="address" value="{{ old('address') }}">
                </div>
                <div class="field-row">
                    <label for="timezone">Timezone</label>
                    <select class="px-4 py-2" name="timezone" id="timezone">
                        @foreach(['Africa/Douala', 'Africa/Lagos', 'UTC'] as $zone)
                            <option value="{{ $zone }}" {{ old('timezone', 'Africa/Douala') === $zone ? 'selected' : '' }}>{{ $zone }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field-row">
                    <label for="currency">Currency</label>
                    <select class="px-4 py-2" name="currency" id="currency">
                        @foreach(['XAF', 'USD', 'EUR', 'NGN', 'GHS'] as $code)
                            <option value="{{ $code }}" {{ old('currency', 'XAF') === $code ? 'selected' : '' }}>{{ $code }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="button" id="to-services" class="mt-4 bg-brand-gold text-brand-blue font-bold rounded-full px-5 py-2.5">Continue to services</button>
            </section>

            <section class="step" data-step="7">
                <button type="button" class="back-step" data-back="services">Back</button>
                @if(($selected ?? '') === 'MESSAGING')
                    <h2 class="text-xl font-bold">Choose a plan</h2>
                    <p class="hint mt-1">Try Whats MAI free for 3 days.</p>
                    <input type="checkbox" name="modules[]" value="MESSAGING" checked hidden>
                    <div class="duration-grid">
                        @foreach(app(\App\Services\Cloud\CloudMbolePrice::class)->periods() as $period)
                            <label class="duration-card">
                                <input type="radio" name="mai_days" value="{{ $period['days'] }}" data-title="{{ $period['title'] }}" data-amount="{{ (int) $period['days'] === 3 ? '0' : number_format((float) $period['amount'], 0) }}" {{ (int) old('mai_days', 3) === (int) $period['days'] ? 'checked' : '' }}>
                                <strong>{{ $period['title'] }}</strong>
                                <span>{{ (int) $period['days'] === 3 ? 'Free' : number_format((float) $period['amount'], 0).' XAF' }}</span>
                            </label>
                        @endforeach
                    </div>
                    <div class="plan-summary" id="plan-summary">
                        <strong>Plan summary</strong>
                        <div><span>Selected plan</span><span id="plan-name">3-day trial</span></div>
                        <div><span>Due today</span><span id="plan-due">0 XAF</span></div>
                    </div>
                @else
                <h2 class="text-xl font-bold">Services</h2>
                <p class="hint mt-1">Select one or more. The total updates as you tick them.</p>
                <div class="service-grid">
                @foreach($plans as $plan)
                    @if(($selected ?? '') !== '' && ($selected ?? '') !== $plan->module->code)
                        @continue
                    @endif
                    <label class="service-card" data-service="{{ $plan->module->code }}">
                        <input type="checkbox" name="modules[]" value="{{ $plan->module->code }}" data-price="{{ $plan->price }}" data-name="{{ $plan->name }}" {{ old('modules') ? (in_array($plan->module->code, (array) old('modules'), true) ? 'checked' : '') : (($selected ?? '') === $plan->module->code ? 'checked' : '') }}>
                        <span>
                            <strong>{{ $plan->name }}</strong>
                            <span class="block text-sm">{{ number_format((float) $plan->price, 0) }} {{ $plan->currency }} per {{ strtolower($plan->billing_interval ?: 'month') }}</span>
                            <span class="block text-sm">Trial: {{ (int) $plan->trial_value }} {{ strtolower($plan->trial_unit) }}{{ (int) $plan->trial_value === 1 ? '' : 's' }}</span>
                            <span class="block text-sm">{{ $plan->module->description }}</span>
                        </span>
                    </label>
                @endforeach
                </div>
                @endif
                @if(($selected ?? '') !== 'MESSAGING')
                <div class="service-grid">
                <div class="rounded-2xl border border-gray-200 p-4" id="price-summary">
                    <strong>Selected modules</strong>
                    <div id="price-lines"></div>
                    <div class="flex justify-between mt-2"><span>Monthly total</span><span id="price-total">0</span></div>
                    <div class="flex justify-between"><span>Free trial</span><span>{{ $quote['trial'] }}</span></div>
                    <p class="text-sm mt-2">Pay now with MTN, Orange, VISA, or crypto. The free trial does not charge you.</p>
                </div>
                <div>
                    <h3 class="text-left font-semibold mb-2">Digital Signature</h3>
                    <div id="signature-prompt" class="signature-prompt">
                        <strong>Signature Required</strong>
                        <p class="text-sm mt-1 mb-3">A digital signature is required to finish this subscription.</p>
                        <button type="button" id="open-signature" class="signature-add">Add Signature</button>
                    </div>
                    <div id="signature-done" class="signature-done" hidden>
                        <strong>Signature captured</strong>
                        <img id="signature-preview" alt="Your signature">
                        <button type="button" id="resign-signature" class="signature-add mt-3">Re-sign</button>
                    </div>
                </div>
                </div>
                <p class="form-error mt-3 rounded-xl px-3 py-2" id="signature-error" hidden>Add your signature before continuing.</p>
                @endif
                <input type="hidden" name="signature" id="signature" value="">
                <fieldset class="mt-4 text-left" id="pay-block">
                    <legend class="font-semibold mb-2">{{ ($selected ?? '') === 'MESSAGING' ? 'Payment options for paid plans' : 'Payment method, if you pay now' }}</legend>
                    <div class="{{ ($selected ?? '') === 'MESSAGING' ? 'pay-grid' : 'flex flex-wrap gap-2' }}">
                        @foreach(['MTN' => 'MTN MoMo', 'ORANGE' => 'Orange Money', 'VISA' => 'VISA'] + ((($selected ?? '') === 'MESSAGING') ? [] : ['CRYPTO' => 'Crypto']) as $code => $label)
                            <label class="{{ ($selected ?? '') === 'MESSAGING' ? 'pay-card' : 'rounded-full border border-brand-gold px-4 py-2 font-bold' }} {{ in_array($code, ['MTN', 'ORANGE'], true) ? 'pay-local' : '' }}">
                                <input type="radio" name="payment_method" value="{{ $code }}" {{ old('payment_method') === $code ? 'checked' : '' }}>
                                <strong>{{ $label }}</strong>
                            </label>
                        @endforeach
                    </div>
                    @if(($selected ?? '') === 'MESSAGING')
                        <p class="hint mt-2">Mobile money is available in Cameroon. Card and crypto are available internationally.</p>
                    @endif
                </fieldset>
                <p class="form-error mt-3 rounded-xl px-3 py-2" id="pay-method-error" hidden>Choose MTN, Orange, VISA, or crypto before paying.</p>
                <div class="flex flex-col sm:flex-row items-center justify-center gap-3 mt-4">
                    <button type="submit" name="start_mode" value="trial" id="start-trial" class="bg-brand-gold text-brand-blue font-bold rounded-full px-5 py-2.5">Start free trial</button>
                    @if(($selected ?? '') === 'MESSAGING')
                    <p class="hint" id="trial-note">No payment required.</p>
                    @endif
                    <button type="submit" name="start_mode" value="pay" id="pay-now" class="bg-brand-gold text-brand-blue font-bold rounded-full px-5 py-2.5">{{ ($selected ?? '') === 'MESSAGING' ? 'Continue' : 'Pay' }}</button>
                </div>
            </section>
        </form>
        @if(($selected ?? '') !== 'MESSAGING')
        <div id="signature-modal" hidden>
            <div class="signature-dialog" role="dialog" aria-labelledby="signature-title">
                <h3 id="signature-title">Add your signature</h3>
                <canvas id="signature-pad" width="640" height="180"></canvas>
                <div class="flex flex-wrap gap-2 mt-3">
                    <button type="button" id="use-signature" class="bg-brand-gold text-brand-blue font-bold rounded-full px-4 py-2">Use this signature</button>
                    <button type="button" id="clear-signature" class="underline text-sm">Clear</button>
                    <button type="button" id="close-signature" class="underline text-sm">Close</button>
                </div>
            </div>
        </div>
        @endif
        @endif
    </div>
</section>
@endsection

@push('scripts')
<script>
    (function () {
        var form = document.getElementById('build-company');
        if (!form) return;
        var token = form.querySelector('input[name="_token"]').value;
        var kind = document.getElementById('account-kind');
        var lines = document.getElementById('price-lines');
        var total = document.getElementById('price-total');
        function show(step) {
            var nodes = form.querySelectorAll('.step');
            var current = String(step);
            for (var i = 0; i < nodes.length; i++) {
                nodes[i].className = nodes[i].getAttribute('data-step') === current ? 'step on' : 'step';
            }
            var stages = document.querySelectorAll('#stage-rail li');
            for (var s = 0; s < stages.length; s++) {
                var n = stages[s].getAttribute('data-stage');
                var cls = '';
                if (n === '6' && kind && kind.value === 'personal') cls = 'skip';
                else if (n === current) cls = 'on';
                else if (parseInt(n, 10) < parseInt(current, 10)) cls = 'done';
                stages[s].className = cls;
            }
        }
        function paint() {
            if (!lines || !total) return;
            var sum = 0;
            var html = '';
            var boxes = form.querySelectorAll('input[name="modules[]"]');
            for (var i = 0; i < boxes.length; i++) {
                if (!boxes[i].checked) continue;
                var price = parseFloat(boxes[i].getAttribute('data-price') || '0');
                sum += price;
                html += '<div class="flex justify-between"><span>' + boxes[i].getAttribute('data-name') + '</span><span>' + price + '</span></div>';
            }
            lines.innerHTML = html;
            total.textContent = sum + ' XAF';
        }
        function post(url, body, done) {
            var data = new FormData();
            data.append('_token', token);
            Object.keys(body).forEach(function (key) { data.append(key, body[key]); });
            fetch(url, {
                method: 'POST',
                body: data,
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': token }
            }).then(function (response) {
                if (response.status === 419) {
                    window.location.reload();
                    return null;
                }
                return response.json().then(function (json) { done(response.ok, json); });
            }).catch(function () { done(false, { message: 'Try again.' }); });
        }
        function splitName(value) {
            var name = (value || '').replace(/\s+/g, ' ').trim();
            if (!name) return ['', ''];
            var parts = name.split(' ');
            var first = parts.shift();
            var last = parts.join(' ').trim();
            return [first, last || first];
        }
        function writeName() {
            var parts = splitName(document.getElementById('full-name').value);
            document.getElementById('first-name').value = parts[0];
            document.getElementById('last-name').value = parts[1];
            return (parts[0] + ' ' + parts[1]).trim();
        }
        function personName() {
            return writeName();
        }
        var resendTimer = null;
        function startResendWait() {
            var left = 20;
            var button = document.getElementById('resend-code');
            var label = document.getElementById('resend-wait');
            if (resendTimer) clearInterval(resendTimer);
            function paintWait() {
                var minutes = Math.floor(left / 60);
                var seconds = left % 60;
                label.textContent = left > 0
                    ? 'You can resend the code in ' + minutes + ':' + (seconds < 10 ? '0' : '') + seconds
                    : 'You can resend the code.';
                button.disabled = left > 0;
            }
            paintWait();
            resendTimer = setInterval(function () {
                left -= 1;
                if (left <= 0) {
                    left = 0;
                    clearInterval(resendTimer);
                }
                paintWait();
            }, 1000);
        }
        function mbolePhone() {
            var dial = document.getElementById('dial');
            var field = document.getElementById('phone');
            var code = dial ? String(dial.value || '237').replace(/\D+/g, '') : '237';
            var digits = (field && field.value ? field.value : '').replace(/\D+/g, '');
            if (code && code !== '237' && digits.indexOf('237') === 0) {
                var rest = digits.slice(3);
                if (rest.length >= 7 && rest.length <= 10) digits = rest;
            }
            if (code && digits.indexOf(code) === 0 && digits.length >= code.length + 7) return '+' + digits;
            digits = digits.replace(/^0+/, '');
            return '+' + code + digits;
        }
        function paintPay() {
            var dial = document.getElementById('dial');
            var local = dial && String(dial.value) === '237';
            var cards = document.querySelectorAll('.pay-local');
            for (var i = 0; i < cards.length; i++) cards[i].hidden = !local;
        }
        function phoneFields() {
            var dial = document.getElementById('dial');
            var field = document.getElementById('phone');
            return {
                phone: field && field.value ? field.value : '',
                dial: dial ? String(dial.value || '').replace(/\D+/g, '') : ''
            };
        }
        function sendCode(errorId) {
            var error = document.getElementById(errorId);
            error.hidden = true;
            var fields = phoneFields();
            post('{{ route('cloud.register.otp') }}', {
                phone: fields.phone,
                dial: fields.dial,
                account_kind: kind.value
            }, function (ok, json) {
                if (!ok) {
                    error.hidden = false;
                    error.textContent = json.message || 'The code could not be sent.';
                    return;
                }
                show(3);
                startResendWait();
            });
        }
        function applyKnownCompany() {
            var full = personName();
            document.getElementById('company-name').value = full;
            document.getElementById('company-phone').value = mbolePhone();
            document.getElementById('company-email').value = '';
            document.getElementById('company-known').textContent = full;
            return full;
        }
        document.getElementById('pick-personal').onclick = function () {
            kind.value = 'personal';
            var plan = document.getElementById('mai-plan');
            if (plan) plan.value = 'trial';
            if (form.getAttribute('data-mai') === '1') {
                beginMaiLink();
                return;
            }
            document.getElementById('name-title').textContent = 'Your name';
            show(2);
        };
        document.getElementById('pick-company').onclick = function () {
            if (form.getAttribute('data-mai') === '1') {
                kind.value = 'personal';
                var paid = document.getElementById('mai-plan');
                if (paid) paid.value = 'paid';
                beginMaiLink();
                return;
            }
            kind.value = 'company';
            document.getElementById('name-title').textContent = 'Contact person';
            show(2);
        };
        var sendCodeBtn = document.getElementById('send-code');
        if (sendCodeBtn) sendCodeBtn.onclick = function () { sendCode('send-error'); };
        var resendCodeBtn = document.getElementById('resend-code');
        if (resendCodeBtn) resendCodeBtn.onclick = function () {
            if (this.disabled) return;
            sendCode('code-error');
        };
        var maiLinkTimer = null;
        var maiQrClock = null;
        var maiQrShownAt = 0;
        var maiMode = 'code';
        var QR_LIFE = 60000;
        function setMaiMode(mode) {
            maiMode = mode === 'qr' ? 'qr' : 'code';
            var codeBtn = document.getElementById('mai-use-code');
            var qrBtn = document.getElementById('mai-use-qr');
            var box = document.getElementById('mai-code-box');
            var image = document.getElementById('mai-qr');
            var wait = document.getElementById('mai-qr-wait');
            var timer = document.getElementById('mai-qr-timer');
            var refresh = document.getElementById('mai-qr-refresh');
            var error = document.getElementById('mai-qr-error');
            if (box) box.hidden = maiMode !== 'code';
            if (maiMode !== 'qr') {
                if (image) image.hidden = true;
                if (wait) wait.hidden = true;
                if (timer) { timer.hidden = true; timer.textContent = ''; }
                if (refresh) refresh.hidden = true;
                maiQrShownAt = 0;
            }
            if (error) error.hidden = true;
            function mark(button, on) {
                if (!button) return;
                button.classList.toggle('bg-brand-gold', on);
                button.classList.toggle('text-brand-blue', on);
                button.classList.toggle('bg-white/15', !on);
                button.classList.toggle('border', !on);
                button.classList.toggle('border-brand-gold', !on);
                button.classList.toggle('text-brand-gold', !on);
                button.setAttribute('aria-pressed', on ? 'true' : 'false');
            }
            mark(codeBtn, maiMode === 'code');
            mark(qrBtn, maiMode === 'qr');
        }
        function paintMaiQrTimer() {
            var timer = document.getElementById('mai-qr-timer');
            var refresh = document.getElementById('mai-qr-refresh');
            if (maiMode !== 'qr' || !maiQrShownAt) {
                if (timer) { timer.hidden = true; timer.textContent = ''; }
                return;
            }
            if (timer) timer.hidden = false;
            var left = Math.max(0, QR_LIFE - (Date.now() - maiQrShownAt));
            if (timer) timer.textContent = left > 0
                ? ('This code is valid for ' + Math.ceil(left / 1000) + 's')
                : 'This code expired. Refresh for a new one.';
            if (refresh && left <= 0) refresh.hidden = false;
        }
        function paintMaiQr(json) {
            var image = document.getElementById('mai-qr');
            var wait = document.getElementById('mai-qr-wait');
            var timer = document.getElementById('mai-qr-timer');
            var error = document.getElementById('mai-qr-error');
            var refresh = document.getElementById('mai-qr-refresh');
            if (json && json.redirect) {
                if (maiLinkTimer) clearInterval(maiLinkTimer);
                window.location = json.redirect;
                return;
            }
            if (json && json.status === 'CONNECTED') {
                window.location = '{{ route('whatsapp.mai.inbox') }}';
                return;
            }
            if (maiMode !== 'qr') {
                var codeOnly = document.getElementById('mai-pair');
                if (codeOnly && json && json.pairing_code) {
                    codeOnly.hidden = false;
                    codeOnly.textContent = json.pairing_code;
                    var copyCode = document.getElementById('mai-copy');
                    if (copyCode) copyCode.hidden = false;
                }
                if (image) image.hidden = true;
                if (wait) wait.hidden = true;
                if (timer) { timer.hidden = true; timer.textContent = ''; }
                if (refresh) refresh.hidden = true;
                if (error) {
                    if (json && json.error && !(json.pairing_code)) {
                        error.hidden = false;
                        error.textContent = json.error;
                    } else {
                        error.hidden = true;
                    }
                }
                return;
            }
            if (json && json.status === 'CONNECTING' && !json.qr) {
                if (wait) {
                    wait.hidden = false;
                    wait.textContent = @json(($selected ?? '') === 'MESSAGING' ? 'Opening Whats MAI…' : 'Opening your workspace…');
                }
                if (image) image.hidden = true;
                return;
            }
            if (json && json.qr && image) {
                var stillGood = maiQrShownAt && (Date.now() - maiQrShownAt) < QR_LIFE && image.src && image.src.indexOf('data:image') === 0 && !image.hidden;
                if (!stillGood) {
                    image.src = json.qr;
                    image.hidden = false;
                    if (timer) timer.hidden = false;
                    if (wait) wait.hidden = true;
                    maiQrShownAt = Date.now() - (json.qr_age_ms || 0);
                    if (refresh) refresh.hidden = true;
                    paintMaiQrTimer();
                }
            } else if (wait && json && !json.qr) {
                wait.hidden = false;
                wait.textContent = (json.error) ? String(json.error) : (json.status === 'CONNECTING' ? 'Connecting your WhatsApp…' : 'Preparing the QR code…');
                if (refresh && json.error) refresh.hidden = false;
            }
            if (error) {
                if (json && json.error && !json.qr) {
                    error.hidden = false;
                    error.textContent = json.error;
                } else {
                    error.hidden = true;
                }
            }
        }
        function watchMaiLink() {
            if (maiLinkTimer) clearInterval(maiLinkTimer);
            maiLinkTimer = setInterval(function () {
                fetch('{{ route('whatsapp.mai.begin.status') }}', { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
                    .then(function (response) { return response.json(); })
                    .then(function (json) {
                        paintMaiQr(json);
                        if (maiMode === 'qr' && maiQrShownAt && Date.now() - maiQrShownAt >= QR_LIFE && !(json && (json.status === 'CONNECTED' || json.status === 'CONNECTING' || json.redirect))) {
                            var refresh = document.getElementById('mai-qr-refresh');
                            if (refresh && !refresh.disabled) refresh.click();
                        }
                    })
                    .catch(function () {});
            }, 1000);
        }
        function beginMaiLink(forceQr) {
            show(8);
            if (!forceQr) {
                setMaiMode('code');
                return;
            }
            setMaiMode('qr');
            var wait = document.getElementById('mai-qr-wait');
            var plan = document.getElementById('mai-plan');
            var error = document.getElementById('mai-qr-error');
            if (wait) { wait.hidden = false; wait.textContent = 'Preparing the QR code…'; }
            post('{{ route('whatsapp.mai.begin') }}', {
                mai_plan: plan ? plan.value : 'trial'
            }, function (ok, json) {
                if (!ok) {
                    if (error) {
                        error.hidden = false;
                        error.textContent = (json && json.message) || 'WhatsApp could not be started.';
                    }
                    var refresh = document.getElementById('mai-qr-refresh');
                    if (refresh) refresh.hidden = false;
                    return;
                }
                paintMaiQr(json);
                watchMaiLink();
                if (maiQrClock) clearInterval(maiQrClock);
                maiQrClock = setInterval(paintMaiQrTimer, 1000);
            });
        }
        var useQr = document.getElementById('mai-use-qr');
        var useCode = document.getElementById('mai-use-code');
        if (useQr) useQr.onclick = function () {
            beginMaiLink(true);
        };
        if (useCode) useCode.onclick = function () {
            setMaiMode('code');
        };
        var codeGo = document.getElementById('mai-code-go');
        if (codeGo) codeGo.onclick = function () {
            var phone = document.getElementById('mai-link-phone');
            var dial = document.getElementById('dial');
            var raw = phone ? String(phone.value || '').replace(/\D+/g, '') : '';
            var existing = document.getElementById('mai-pair');
            post('{{ route('whatsapp.mai.begin.pair') }}', {
                phone: phone ? phone.value : '',
                dial: raw.length >= 11 ? '' : (dial ? String(dial.value || '').replace(/\D+/g, '') : ''),
                fresh: existing && !existing.hidden ? 1 : 0
            }, function (ok, json) {
                var error = document.getElementById('mai-qr-error');
                if (!ok) {
                    if (error) { error.hidden = false; error.textContent = (json && (json.message || json.error)) || 'The link code could not be created.'; }
                    return;
                }
                paintMaiQr(json);
                watchMaiLink();
            });
        };
        var maiToLink = document.getElementById('mai-to-link');
        if (maiToLink) maiToLink.onclick = function () {
            var err = document.getElementById('send-error');
            var fields = phoneFields();
            if (!fields.phone) {
                if (err) { err.hidden = false; err.textContent = 'Enter your phone number.'; }
                return;
            }
            if (err) err.hidden = true;
            beginMaiLink();
        };
        var maiCopy = document.getElementById('mai-copy');
        if (maiCopy) maiCopy.onclick = function () {
            var node = document.getElementById('mai-pair');
            var code = node ? String(node.textContent || '').replace(/\s+/g, '') : '';
            if (!code) return;
            var done = function () { maiCopy.textContent = 'Copied'; };
            if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(code).then(done).catch(done);
            else done();
        };
        document.addEventListener('visibilitychange', function () {
            if (!document.hidden && maiLinkTimer) {
                fetch('{{ route('whatsapp.mai.begin.status') }}', { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
                    .then(function (response) { return response.json(); })
                    .then(paintMaiQr)
                    .catch(function () {});
            }
        });
        window.addEventListener('pageshow', function () {
            if (!maiLinkTimer) return;
            fetch('{{ route('whatsapp.mai.begin.status') }}', { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
                .then(function (response) { return response.json(); })
                .then(paintMaiQr)
                .catch(function () {});
        });
        var maiRefresh = document.getElementById('mai-qr-refresh');
        if (maiRefresh) maiRefresh.onclick = function () {
            maiRefresh.disabled = true;
            maiRefresh.textContent = 'Refreshing…';
            fetch('{{ route('whatsapp.mai.begin.qr') }}', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]') ? document.querySelector('meta[name="csrf-token"]').content : (document.querySelector('input[name="_token"]') || {}).value || '',
                    'Content-Type': 'application/json'
                },
                body: '{}'
            }).then(function (response) { return response.json(); })
                .then(function (json) {
                    maiRefresh.disabled = false;
                    maiRefresh.textContent = 'Refresh QR code';
                    paintMaiQr(json);
                }).catch(function () {
                    maiRefresh.disabled = false;
                    maiRefresh.textContent = 'Refresh QR code';
                    maiRefresh.hidden = false;
                });
        };
        var verifyingCode = false;
        document.getElementById('check-code').onclick = function () {
            if (verifyingCode) return;
            var error = document.getElementById('code-error');
            error.hidden = true;
            var fields = phoneFields();
            verifyingCode = true;
            this.disabled = true;
            var button = this;
            post('{{ route('cloud.register.otp.verify') }}', {
                phone: fields.phone,
                dial: fields.dial,
                code: document.getElementById('otp-code').value,
                mai: form.getAttribute('data-mai') === '1' ? '1' : ''
            }, function (ok, json) {
                if (!ok) {
                    verifyingCode = false;
                    button.disabled = false;
                    error.hidden = false;
                    error.textContent = json.message || 'That code does not match.';
                    return;
                }
                if (form.getAttribute('data-mai') === '1') {
                    verifyingCode = false;
                    button.disabled = false;
                    beginMaiLink();
                    return;
                }
                post('{{ route('cloud.register.identity') }}', {
                    phone: fields.phone,
                    dial: fields.dial,
                    account_kind: kind.value
                }, function (named, identity) {
                    document.getElementById('full-name').value = named ? (identity.name || '') : '';
                    writeName();
                    var note = document.getElementById('name-note');
                    if (form.getAttribute('data-mai') === '1') {
                        note.textContent = @json(($selected ?? '') === 'MESSAGING' ? "Enter the name you'd like to use on Whats MAI." : 'Enter the name for this account.');
                    } else if (named && identity.source === 'campay') {
                        note.textContent = kind.value === 'company'
                            ? 'Campay returned this name for the contact person. Change it if it is not correct.'
                            : 'Campay returned this name for the phone number. Change it if it is not you.';
                    } else if (named && identity.source === 'whatsapp') {
                        note.textContent = 'This name is the one saved on WhatsApp for this number. Change it if it is not you.';
                    } else {
                        note.textContent = 'Campay and WhatsApp did not return a name. Enter it.';
                    }
                    show(4);
                });
            });
        };
        document.getElementById('after-name').onclick = function () {
            writeName();
            applyKnownCompany();
            if (kind.value === 'personal') {
                show(7);
                return;
            }
            show(6);
        };
        document.getElementById('to-services').onclick = function () { show(7); };
        var ink = false;
        var savedUrl = '';
        var pad = document.getElementById('signature-pad');
        var modal = document.getElementById('signature-modal');
        var padCtx = pad ? pad.getContext('2d') : null;
        if (pad && padCtx) {
        padCtx.lineWidth = 2.2;
        padCtx.lineCap = 'round';
        padCtx.strokeStyle = '#0b3f90';
        function padPoint(event) {
            var rect = pad.getBoundingClientRect();
            var source = event.touches ? event.touches[0] : event;
            return {
                x: (source.clientX - rect.left) * (pad.width / rect.width),
                y: (source.clientY - rect.top) * (pad.height / rect.height)
            };
        }
        function drawTo(event) {
            if (!pad.drawing) return;
            event.preventDefault();
            var point = padPoint(event);
            padCtx.lineTo(point.x, point.y);
            padCtx.stroke();
            ink = true;
        }
        function openPad() { modal.hidden = false; }
        pad.addEventListener('mousedown', function (event) {
            pad.drawing = true;
            var point = padPoint(event);
            padCtx.beginPath();
            padCtx.moveTo(point.x, point.y);
        });
        pad.addEventListener('mousemove', drawTo);
        pad.addEventListener('mouseup', function () { pad.drawing = false; });
        pad.addEventListener('mouseleave', function () { pad.drawing = false; });
        pad.addEventListener('touchstart', function (event) {
            pad.drawing = true;
            var point = padPoint(event);
            padCtx.beginPath();
            padCtx.moveTo(point.x, point.y);
        }, { passive: false });
        pad.addEventListener('touchmove', drawTo, { passive: false });
        pad.addEventListener('touchend', function () { pad.drawing = false; });
        document.getElementById('open-signature').onclick = openPad;
        document.getElementById('resign-signature').onclick = openPad;
        document.getElementById('close-signature').onclick = function () { modal.hidden = true; };
        document.getElementById('clear-signature').onclick = function () {
            padCtx.clearRect(0, 0, pad.width, pad.height);
            ink = false;
        };
        document.getElementById('use-signature').onclick = function () {
            if (!ink) return;
            savedUrl = pad.toDataURL('image/png');
            document.getElementById('signature').value = savedUrl;
            document.getElementById('signature-preview').src = savedUrl;
            document.getElementById('signature-prompt').hidden = true;
            document.getElementById('signature-done').hidden = false;
            document.getElementById('signature-error').hidden = true;
            modal.hidden = true;
        };
        }
        var backs = form.querySelectorAll('.back-step');
        for (var b = 0; b < backs.length; b++) {
            backs[b].onclick = function () {
                var target = this.getAttribute('data-back');
                if (target === 'services') {
                    show(kind.value === 'personal' ? 4 : 6);
                    return;
                }
                show(target);
            };
        }
        function paintPlan() {
            if (form.getAttribute('data-mai') !== '1') return;
            var picked = document.querySelector('input[name="mai_days"]:checked');
            var free = !picked || String(picked.value) === '3';
            var block = document.getElementById('pay-block');
            var trialBtn = document.getElementById('start-trial');
            var payBtn = document.getElementById('pay-now');
            var note = document.getElementById('trial-note');
            var name = document.getElementById('plan-name');
            var due = document.getElementById('plan-due');
            if (block) block.classList.toggle('is-off', free);
            if (trialBtn) trialBtn.classList.toggle('is-off', !free);
            if (payBtn) payBtn.classList.toggle('is-off', free);
            if (note) note.classList.toggle('is-off', !free);
            if (picked && name) name.textContent = picked.getAttribute('data-title') || '';
            if (picked && due) due.textContent = (picked.getAttribute('data-amount') || '0') + ' XAF';
            var payError = document.getElementById('pay-method-error');
            if (free && payError) payError.hidden = true;
        }
        form.addEventListener('change', function () {
            paint();
            paintPlan();
        });
        form.addEventListener('submit', function (event) {
            applyKnownCompany();
            if (form.getAttribute('data-mai') === '1') return;
            var error = document.getElementById('signature-error');
            if (!error) return;
            if (!savedUrl) {
                event.preventDefault();
                error.hidden = false;
                return;
            }
            document.getElementById('signature').value = savedUrl;
        });
        var countrySearch = document.getElementById('country-search');
        var countryList = document.getElementById('country-list');
        var dial = document.getElementById('dial');
        if (countrySearch && countryList && dial) {
            var countryItems = countryList.querySelectorAll('.country-item');
            function chosenCountry() {
                var option = dial.options[dial.selectedIndex];
                return option ? option.text : '';
            }
            function filterCountries(query) {
                var q = String(query || '').toLowerCase();
                for (var i = 0; i < countryItems.length; i++) {
                    countryItems[i].hidden = countryItems[i].textContent.toLowerCase().indexOf(q) === -1;
                }
            }
            countrySearch.addEventListener('focus', function () {
                countrySearch.value = '';
                filterCountries('');
                countryList.hidden = false;
            });
            countrySearch.addEventListener('input', function () {
                countryList.hidden = false;
                filterCountries(countrySearch.value);
            });
            function writeDialCode() {
                var field = document.getElementById('phone');
                if (!field) return;
                var code = String(dial.value || '').replace(/\D+/g, '');
                if (!code) return;
                var previous = field.getAttribute('data-code') || '';
                var digits = String(field.value || '').replace(/\D+/g, '');
                if (previous && digits.indexOf(previous) === 0) digits = digits.slice(previous.length);
                digits = digits.replace(/^0+/, '');
                field.value = code + digits;
                field.setAttribute('data-code', code);
            }
            countryList.addEventListener('click', function (event) {
                var button = event.target.closest('.country-item');
                if (!button) return;
                dial.value = button.getAttribute('data-dial');
                for (var i = 0; i < countryItems.length; i++) {
                    countryItems[i].classList.toggle('is-on', countryItems[i] === button);
                }
                writeDialCode();
                dial.dispatchEvent(new Event('change', { bubbles: true }));
                countrySearch.value = chosenCountry();
                countryList.hidden = true;
            });
            document.addEventListener('click', function (event) {
                if (countrySearch.contains(event.target) || countryList.contains(event.target)) return;
                countryList.hidden = true;
                countrySearch.value = chosenCountry();
            });
            dial.addEventListener('change', function () {
                countrySearch.value = chosenCountry();
                writeDialCode();
            });
            countrySearch.value = chosenCountry();
            writeDialCode();
        }
        var countryName = document.getElementById('country-name');
        if (dial) {
            var showCountry = function () {
                if (countryName) {
                    var option = dial.options[dial.selectedIndex];
                    countryName.textContent = option ? (option.getAttribute('data-name') || option.text) : '';
                }
                paintPay();
            };
            dial.onchange = showCountry;
            showCountry();
        }
        var boxes = document.querySelectorAll('.otp-box');
        var codeField = document.getElementById('otp-code');
        if (boxes.length && codeField) {
            var writeCode = function () {
                var code = '';
                for (var i = 0; i < boxes.length; i++) code += boxes[i].value || '';
                codeField.value = code;
            };
            function fillBoxes(digits) {
                for (var i = 0; i < boxes.length; i++) boxes[i].value = digits.charAt(i) || '';
                writeCode();
            }
            for (var b = 0; b < boxes.length; b++) {
                boxes[b].oninput = function () {
                    var digits = (this.value || '').replace(/\D/g, '');
                    if (digits.length > 1) {
                        fillBoxes(digits);
                        var focusAt = boxes[Math.min(digits.length, boxes.length) - 1];
                        if (focusAt) focusAt.focus();
                        return;
                    }
                    this.value = digits;
                    writeCode();
                    if (this.value && this.nextElementSibling && this.nextElementSibling.className.indexOf('otp-box') !== -1) this.nextElementSibling.focus();
                };
                boxes[b].onkeydown = function (event) {
                    if (event.key === 'Backspace' && !this.value && this.previousElementSibling) this.previousElementSibling.focus();
                };
            }
            boxes[0].onpaste = function (event) {
                var text = (event.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '').slice(0, boxes.length);
                if (!text) return;
                event.preventDefault();
                for (var i = 0; i < boxes.length; i++) boxes[i].value = text.charAt(i) || '';
                writeCode();
            };
        }
        paintPay();
        paint();
        paintPlan();
        @php
            $resume = 1;
            if ($errors->any()) {
                $resume = 4;
                if ($errors->has('modules') || $errors->has('signature')) {
                    $resume = 7;
                } elseif ($errors->has('country') || $errors->has('city') || $errors->has('address') || $errors->has('timezone') || $errors->has('currency')) {
                    $resume = 6;
                } elseif ($errors->has('first_name') || $errors->has('last_name') || $errors->has('full_name')) {
                    $resume = 4;
                } elseif ($errors->has('phone') && ! $errors->has('password') && ! $errors->has('email') && ! $errors->has('username')) {
                    $resume = 2;
                }
            } elseif (session('not_permitted') && strpos((string) session('not_permitted'), 'Verify the phone') !== false) {
                $resume = 3;
            } elseif (session('not_permitted') && (strpos((string) session('not_permitted'), 'username') !== false || strpos((string) session('not_permitted'), 'email') !== false)) {
                $resume = 5;
            } elseif (session('not_permitted') && strpos((string) session('not_permitted'), 'crypto') !== false) {
                $resume = 7;
            }
        @endphp
        @if($resume > 1)
        if (kind) kind.value = '{{ old('account_kind', 'company') }}';
        show({{ $resume }});
        @endif
        var payNow = document.getElementById('pay-now');
        if (payNow) {
            payNow.addEventListener('click', function (event) {
                if (form.getAttribute('data-mai') === '1') {
                    var days = document.querySelector('input[name="mai_days"]:checked');
                    if (!days || String(days.value) === '3') return;
                }
                var picked = document.querySelector('input[name="payment_method"]:checked');
                var note = document.getElementById('pay-method-error');
                if (picked) {
                    if (note) note.hidden = true;
                    return;
                }
                event.preventDefault();
                if (note) note.hidden = false;
            });
        }
        var featureList = document.getElementById('mai-features');
        var featureDetail = document.getElementById('mai-detail');
        var featureText = document.getElementById('mai-detail-text');
        var featureClose = document.getElementById('mai-detail-close');
        if (featureList && featureDetail && featureText) {
            featureList.addEventListener('click', function (event) {
                var button = event.target.closest('button');
                if (!button || !featureList.contains(button)) return;
                if (featureText.textContent === button.getAttribute('data-detail') && !featureDetail.hidden) {
                    featureDetail.hidden = true;
                    featureText.textContent = '';
                    return;
                }
                featureText.textContent = button.getAttribute('data-detail') || '';
                featureDetail.hidden = false;
            });
            if (featureClose) {
                featureClose.addEventListener('click', function () {
                    featureDetail.hidden = true;
                    featureText.textContent = '';
                });
            }
        }
    })();
</script>
@endpush

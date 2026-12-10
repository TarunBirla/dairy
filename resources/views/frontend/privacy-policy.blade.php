@extends('layouts.frontend')

@section('title', 'Privacy Policy | SmartDairyWala')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-14 space-y-8">
    <div class="space-y-3">
        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-blue-50 text-[#002e79] text-xs font-black uppercase tracking-wider">
            Legal &amp; Privacy
        </div>
        <h1 class="text-3xl sm:text-4xl font-black text-slate-900 tracking-tight">
            Privacy Policy — Smart Dairywala Farmer
        </h1>
        <p class="text-xs text-slate-500">
            Effective Date: December 10, 2026 &bull; Developer: Smart Dairywala
        </p>
    </div>

    <div class="bg-white rounded-3xl p-6 sm:p-10 border border-slate-200/90 shadow-xs space-y-6 text-sm text-slate-700 leading-relaxed">
        <section class="space-y-2">
            <h2 class="text-lg font-bold text-slate-900">1. Overview</h2>
            <p>
                Smart Dairywala (&ldquo;we&rdquo;, &ldquo;our&rdquo;, or &ldquo;us&rdquo;) operates the
                <strong>Smart Dairywala Farmer</strong> mobile application and the
                <a href="https://smartdairywala.com" class="text-[#002e79] underline">smartdairywala.com</a>
                platform. This Privacy Policy explains how we collect, use, and protect information when registered dairy farmers use our mobile application.
            </p>
        </section>

        <section class="space-y-2">
            <h2 class="text-lg font-bold text-slate-900">2. Information We Collect</h2>
            <ul class="list-disc pl-5 space-y-1.5">
                <li><strong>Account &amp; Profile Information:</strong> Name, phone number, farmer code, dairy/collection center association, and optional profile photo uploaded by you.</li>
                <li><strong>Financial &amp; Dairy Records:</strong> Milk collection quantities, FAT/SNF/CLR readings, applied rate charts, invoices, passbook entries, advances, settlements, and bank/UPI details provided for milk payment settlements.</li>
                <li><strong>Support &amp; Service Requests:</strong> Product orders, emergency requests, and support ticket messages submitted through the app.</li>
                <li><strong>Device &amp; Notification Data:</strong> Firebase Cloud Messaging (FCM) device token used strictly to deliver milk collection and billing notifications.</li>
            </ul>
        </section>

        <section class="space-y-2">
            <h2 class="text-lg font-bold text-slate-900">3. How We Use Information</h2>
            <ul class="list-disc pl-5 space-y-1.5">
                <li>Authenticate your farmer account and maintain your session securely.</li>
                <li>Display real-time milk collections, rate charts, passbook ledger, invoices, and payment settlements.</li>
                <li>Process product orders, emergency requests, bank detail update requests, and support tickets.</li>
                <li>Send push notifications for milk collection entries and important dairy updates.</li>
            </ul>
        </section>

        <section class="space-y-2">
            <h2 class="text-lg font-bold text-slate-900">4. Data Sharing &amp; Third-Party Services</h2>
            <p>
                We do <strong>not</strong> sell or rent your personal data. Your dairy and billing records are accessible only to you and your authorized Dairy / Collection Center administrator. We use <strong>Google Firebase Cloud Messaging (FCM)</strong> solely to deliver push notifications.
            </p>
        </section>

        <section class="space-y-2">
            <h2 class="text-lg font-bold text-slate-900">5. Data Security &amp; Retention</h2>
            <p>
                All communication between the Smart Dairywala Farmer app and our servers is encrypted using HTTPS (TLS). We retain your account and dairy transaction records for as long as your farmer account remains active with your dairy or as required for accounting and legal compliance.
            </p>
        </section>

        <section class="space-y-2">
            <h2 class="text-lg font-bold text-slate-900">6. Account &amp; Data Deletion</h2>
            <p>
                Farmer accounts are provisioned by your Dairy Administrator (the app does not support public self-registration). If you wish to deactivate your account or request deletion of your personal data, please contact your Dairy Administrator or reach out to us at
                <a href="mailto:smartdairywala@gmail.com" class="text-[#002e79] underline">smartdairywala@gmail.com</a>
                or via <a href="https://smartdairywala.com/contact" class="text-[#002e79] underline">smartdairywala.com/contact</a>.
            </p>
        </section>

        <section class="space-y-2">
            <h2 class="text-lg font-bold text-slate-900">7. Children&rsquo;s Privacy</h2>
            <p>
                Smart Dairywala Farmer is intended for registered adult dairy farmers and is not directed to children under 13 years of age.
            </p>
        </section>

        <section class="space-y-2">
            <h2 class="text-lg font-bold text-slate-900">8. Contact Us</h2>
            <p>
                For any questions about this Privacy Policy, contact us at:<br>
                <strong>Smart Dairywala</strong><br>
                Email: <a href="mailto:smartdairywala@gmail.com" class="text-[#002e79] underline">smartdairywala@gmail.com</a><br>
                Website: <a href="https://smartdairywala.com/contact" class="text-[#002e79] underline">https://smartdairywala.com/contact</a>
            </p>
        </section>
    </div>
</div>
@endsection

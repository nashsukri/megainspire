<link rel="manifest" href="{{ asset('expenses.webmanifest') }}">
<link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
<meta name="apple-mobile-web-app-title" content="Expenses">
<meta name="theme-color" content="#000000">
{{-- iPhones zoom into the page when a focused field's text is smaller than 16px. --}}
<style>
    @media (max-width: 639.98px) { .fi-page :is(input, select, textarea) { font-size: 16px !important } }
</style>

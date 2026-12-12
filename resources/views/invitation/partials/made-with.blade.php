{{--
    The "Made with Invitefully" mark on free-plan invitations. One shape for every design (a dashed pill with a heart,
    invitation.css .inv-made-with); its colour follows the text around it, so it sits quietly in any theme.
--}}
<a href="{{ route('home') }}" class="inv-made-with">
    {{ __('Made with') }}
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7-4.4-9.5-9C.8 8.6 2.6 4.5 6.4 4.5c2.2 0 3.6 1.3 4.6 2.8 1-1.5 2.4-2.8 4.6-2.8 3.8 0 5.6 4.1 3.9 7.5C19 16.6 12 21 12 21z" /></svg>
    <strong>{{ config('app.name') }}</strong>
</a>

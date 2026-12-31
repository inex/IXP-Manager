<footer class="ixp-footer mt-auto p-3 bg-dark text-light text-center">
    <small>
        IXP Manager V{{ APPLICATION_VERSION }}

        <span>|</span>

        @if( Auth::check() && Auth::getUser()->isSuperUser() )
            Generated in
            {{ sprintf( "%0.3f", microtime(true) - APPLICATION_STARTTIME ) }}
            seconds
        @else
            Copyright &copy; 2009 - {{ now()->format('Y') }} Internet Neutral Exchange Association CLG
        @endif
        <span>|</span>
        Discover IXP Manager at:

        <a href="https://www.ixpmanager.org/">
            <i class="fa fa-globe fa-inverse mx-1"></i>
        </a>

        <a href="https://www.youtube.com/channel/UCeW2fmMTBtE4fnlmg-2-evA">
            <i class="fa-brands fa-youtube fa-inverse mx-1" ></i>
        </a>

        <a  href="https://www.linkedin.com/company/inex---internet-neutral-exchange/">
            <i class="fa-brands fa-linkedin fa-inverse mx-1"></i>
        </a>

        <a  href="https://github.com/inex/IXP-Manager">
            <i class="fa-brands fa-github fa-inverse mx-1"></i>
        </a>

        <a  href="https://docs.ixpmanager.org/latest/">
            <i class="fa fa-book fa-inverse mx-1"></i>
        </a>

    </small>
</footer>
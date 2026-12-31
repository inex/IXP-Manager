<footer class="ixp-footer mt-auto p-3 bg-dark text-light text-center">
    <small>

        IXP Manager V{{ APPLICATION_VERSION }}

        |

        @if( Auth::check() && Auth::getUser()->isSuperUser() )
            Generated in
            {{ sprintf( "%0.3f", microtime(true) - APPLICATION_STARTTIME ) }}
            seconds
        @else
            Copyright &copy; 2009 - {{ now()->format('Y') }} Internet Neutral Exchange Association CLG
        @endif
        |
        Discover INEX at:
        <a href="https://www.inex.ie/">
            <i class="fa fa-globe fa-inverse mx-1"></i>
        </a>

        <a href="https://www.linkedin.com/company/inex---internet-neutral-exchange/">
            <i class="fa-brands fa-linkedin fa-inverse mx-1"></i>
        </a>

        <a href="https://www.facebook.com/comepeerwithme/">
            <i class="fa-brands fa-facebook fa-inverse mx-1" ></i>
        </a>

        <a  href="https://github.com/inex">
            <i class="fa-brands fa-github fa-inverse mx-1"></i>
        </a>

    </small>
</footer>
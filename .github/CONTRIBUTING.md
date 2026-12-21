# How to contribute

Third-party patches are welcomed for adding functionality, fixing bugs, and just correcting typos on IXP Manager.

We want to keep it as easy as possible to contribute changes, but there are a few guidelines that we 
need contributors to follow so that we can accept them.



## Getting Started

* Make sure you have a [GitHub account](https://github.com/)
* Submit a ticket for your issue, assuming one does not already exist.
  * Clearly describe the issue, including steps to reproduce when it is a bug.
  * Make sure you fill in the earliest version you know has the issue.
* Fork the repository on GitHub

## Making Changes

* Create a topic branch from where you want to base your work.
  * This is usually the `main` branch.
  * Only target release branches if you are certain your fix must be on that
    branch.
  * To quickly create a topic branch based on main; `git checkout -b
    fix/main/my_contribution main`. Please avoid working directly on the
    `main` branch.
* Make commits of logical units.
* Check for unnecessary whitespace with `git diff --check` before committing.
* Make sure your commit messages reference issue numbers where appropriate.
* Add or update tests in the existing test classes for the code you changed,
  following [Writing Tests](https://docs.ixpmanager.org/latest/dev/ci/#writing-tests).
  Tests that don't fit the existing suite will need to be changed.

## AI-Assisted Contributions

AI-assisted contributions are welcome from experienced developers. IXP Manager
is critical infrastructure, so if you use AI tools you must have a clear history
of PHP or other software development on your GitHub profile, or tell us about
your experience in the pull request. You must also have reviewed and understood
every change, and be able to stand over it. Please say which AI tools you used
in your pull request.

## Why We Close AI-Generated Pull Requests

AI is a useful development tool, but it's only a tool and not a replacement for
experienced developer skills. While AI tooling will get lots of things right,
LLMs write code without the real-world context of how IXP Manager is used, and
often miss bigger picture issues, particularly architectural considerations. In
practice, this means that raw AI output needs a substantial degree of review,
usually much more than code written by experienced developers. This takes actual
developer time, and lots of it.

So, if we believe a PR is predominantly AI-generated without experienced review,
we're likely to close the pull request with little or no comment. It's not that
we're not interested in the feature; it's because such contributions push the
responsibility of both review and long-term maintenance onto the IXP Manager
development team, and accepting them has a real cost. We want a product which is
sustainable to develop and manage in the longer term.

See
[AI-Assisted Development](https://docs.ixpmanager.org/latest/dev/ai/#ai-assisted-contributions)
for the full policy.

## Not a Developer? Open a Feature Request

If you're not a developer but have an idea, please open a
[feature request](https://github.com/inex/IXP-Manager/issues/new?template=feature_request.md)
instead; we'd love to hear it.

## Submitting Changes

* Sign the [Contributor License Agreement](https://docs.ixpmanager.org/latest/dev/cla/) (`gpg --clearsign inex-cla.txt`) and email it to `operations (at) inex (dot) ie`.
* Push your changes to a topic branch in your fork of the repository.
* Submit a pull request to the repository in the inex organisation.
* Submit a parallel pull request [with new/updated documentation](https://docs.ixpmanager.org/latest/dev/docs/)

# Additional Resources

* [Contributor License Agreement](https://docs.ixpmanager.org/latest/dev/cla/)
* [AI-Assisted Development](https://docs.ixpmanager.org/latest/dev/ai/)
* [General GitHub documentation](http://help.github.com/)
* [GitHub pull request documentation](http://help.github.com/send-pull-requests/)
* [IXP Manager Mailing List](https://www.inex.ie/mailman/listinfo/ixpmanager)


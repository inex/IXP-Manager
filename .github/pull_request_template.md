*PR template - remove this line and edit below*

[BF] Summary of fix - fixes [inex|islandbridgenetworks]/IXP-Manager#x

[NF] New feature summary - closes [inex|islandbridgenetworks]/IXP-Manager#x

*Longer description*
 
**AI tools used:** none / *tool(s), model(s) and what you used them for*

In addition to the above, I have:

 - [ ] if I used AI tools, I have reviewed and understand every change, and I can stand over them
 - [ ] added or updated tests in the existing test classes, following [Writing Tests](https://docs.ixpmanager.org/latest/dev/ci/#writing-tests)
 - [ ] ensured unit tests all run without error
 - [ ] ran psalm and corrected any static analysis issues
 - [ ] ensured all relevant template output is escaped to avoid XSS attached with `<?= $t->ee( $data ) ?>` or equivalent
 - [ ] ensured appropriate checks against user privilege / resources accessed
 - [ ] API calls (particular for add/edit/delete/toggle) are not implemented with GET and use CSRF tokens to avoid CSRF attacks
  

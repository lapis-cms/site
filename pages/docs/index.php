<?php
/** /docs: the documentation starts at the introduction. A route file: no template. */

use Lapis\Routing\Get;
use Tempest\Http\Responses\Redirect;

return #[Get] fn () => new Redirect('/docs/introduction');

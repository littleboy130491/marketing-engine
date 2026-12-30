<?php

namespace App\Services;

/** A refusal by Google or Meta, in words a person can act on. Never contains a token. The code is Meta's, if any. */
class SourceException extends \RuntimeException {}

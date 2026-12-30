<?php

namespace Divi4_MCP;

defined( 'ABSPATH' ) || exit;

/** Raised when a request is turned down. Its message is shown to the AI client. */
final class Refusal extends \RuntimeException {}

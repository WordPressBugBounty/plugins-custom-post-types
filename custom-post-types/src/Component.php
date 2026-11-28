<?php

namespace TotalPress\CustomPostTypes;

defined( 'ABSPATH' ) || exit;

abstract class Component {
	/**
	 * @return mixed
	 */
	abstract public function init_hooks();
}

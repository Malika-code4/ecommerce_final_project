<?php
/** AI assistance: reusable layout header scaffold; the existing head() helper remains supported for legacy views. */
if(!function_exists('render_header')){function render_header(string $title='CampusKart'): void { head($title); }}

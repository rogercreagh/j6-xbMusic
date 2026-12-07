<?php
/*******
 * @package xbMusic
 * @filesource admin/tmpl/schedule/default_batch_body.php
 * @version 0.1.3.0 5th December 2026
 * @author Roger C-O
 * @copyright Copyright (c) Roger Creagh-Osborne, 2026
 * @license GNU/GPLv3 http://www.gnu.org/licenses/gpl-3.0.html
 ******/
defined('_JEXEC') or die;


?>

<div class="container-fluid">
	<div class="row">
		<div class="col-6-lg">
			<div class="controls">
				<p>&nbsp;</p>
				<?php // echo LayoutHelper::render('stations', array()); ?>
				<?php echo $this->filterForm->renderField('dbstid', 'filter'); ?>
			</div>
		</div>
	</div>
</div>

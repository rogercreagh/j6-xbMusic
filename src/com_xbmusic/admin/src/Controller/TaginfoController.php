<?php 
 /*******
 * @package xbMusic
 * @filesource admin/src/Controller/TaginfoController.php
 * @version 0.1.3.0 2nd December 2026
 * @author Roger C-O
 * @copyright Copyright (c) Roger Creagh-Osborne, 2026
 * @license GNU/GPLv3 http://www.gnu.org/licenses/gpl-3.0.html 
 ******/

namespace Crosborne\Component\Xbmusic\Administrator\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Controller\AdminController;

class TaginfoController extends AdminController {

    
    public function getModel($name = 'Taginfo', $prefix = 'Administrator', $config = array('ignore_request' => true)) {
        return parent::getModel($name, $prefix, $config);
    }
       
    public function tagList() {
        $this->setRedirect('index.php?option=com_xbmusic&view=taglist');
    }

}
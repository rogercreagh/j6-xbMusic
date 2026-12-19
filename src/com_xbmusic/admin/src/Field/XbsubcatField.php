<?php
/*******
 * @package xbMusic
 * @filesource admin/src/Field/XbsubcatField.php
 * @version 0.1.3.0 2nd December 2026
 * @author Roger C-O
 * @copyright Copyright (c) Roger Creagh-Osborne, 2026
 * @license GNU/GPLv3 http://www.gnu.org/licenses/gpl-3.0.html 
 * @desc create a form field type to select a category allowing both a parent and a number of levels to be specified.
 * based on code from joomla3|4-/libraires/legacy|src/Form/Field/category|CategoryField.php
 ******/

namespace Crosborne\Component\Xbmusic\Administrator\Field;

defined('JPATH_BASE') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Field\ListField;
use Joomla\Database\DatabaseInterface;
use Crosborne\Component\Xbmusic\Administrator\Helper\XbcommonHelper;
use \stdClass;

/**
 * @name Xbsubcatfield
 * @desc makes category list of subcategories for given itemtype
 * @elements: 
 *      extension (string) - default com_xbmusic, 
 *      published (string) - only published - default true, 
 *      itemtype (string) - required the item type (plural - albums not album), 
 *      showuncat (string) - show the uncategorized category in list - default false, 
 *           (string) - show import date categories children of 'imports' - default false
 * @author rogerco
 *
 */
class XbsubcatField extends ListField {
    
    public function getOptions() {
        $params = ComponentHelper::getParams('com_xbmusic');
        $options = array();
        $extension = $this->element['extension'] ? (string) $this->element['extension'] : 'com_xbmusic';
        $published = $this->element['published'] ? (string) $this->element['published'] : 'true';
        $showuncat  = $this->element['showuncat'] ? (string) $this->element['showuncat'] : 'false';
        $itemtype = (string) $this->element['itemtype'];
        $uncat = XbcommonHelper::getCatByAlias('uncategorised', $extension);
        $defcat = XbcommonHelper::getCat($params->get('defcat_'.$itemtype,''));
        
        
//         if (empty($this->element['itemtype'])) $defcat = ''; //allow any category
//         if ($defcat === '') {
//             //we have no default so simply return all catgories
//         }
//         if ($defcat == $uncat) $showuncat = true; // default is currently uncat so must include it whatever the element says
//         if ((empty($this->element['itemtype'])) || ($defcat->id == 0) ){
//             $defcat = $uncat;
//             $showuncat = false; //it'll be in the list anyway
//         } else {
//         }
        
//         if (!empty($this->element['itemtype'])) {
//             $itemtype = (string) $this->element['itemtype'];
//             $defcat = XbcommonHelper::getCat($params->get('defcat_'.$itemtype));
//         } else {
//             $defcat = $uncat;
//         }
        
        $defopt = [];
        if ($defcat) {
            $defopt = array(array('value'=>$defcat->id, 'text'=>$defcat->title.' (default)'));
        }
        $uncatopt = [];
        if ($showuncat && ($defcat->id != $uncat->id)) {
            $uncatopt = array(array('value'=>$uncat->id, 'text'=>$uncat->title));
        }
        $rootcatid = ($defcat->id == $uncat->id)? 1 : $defcat->id;
        $db = Factory::getContainer()->get(DatabaseInterface::class); //Factory::getDbo();
        $query  = $db->getQuery(true);
        $query->select('*')->from($db->qn('#__categories'));
        $query->where($db->qn('id').' = '.$db->q($rootcatid) );
        $db->setQuery($query);
        $rootcat = $db->loadObject();
        $query->clear();
        $query->select('id AS value, title AS text, level')->from('#__categories');
        $query->where('extension = '.$db->quote($extension));
        $query->where(' lft > '.$rootcat->lft.' AND rgt <='.$rootcat->rgt);
        if ($published == 'true') {
            $query->where('published = 1');
        }
        $query->order('lft');
        $db->setQuery($query);
        $options = $db->loadObjectList();
        $startlevel = $rootcat->level;
        foreach ($options as &$item) {
            if ($item->level>0) {
                $item->text = str_repeat("\u{2003}",$item->level - $startlevel)."\u{2514}\u{2500} ".$item->text;;
            }
        }
        
//        if ($showuncat) {
//            $options[] = array('value'=>$uncat->id, 'text'=>$uncat->title);
//        }
        // Merge options with import cats and anything set in the XML definition.
        $options = array_merge(parent::getOptions(),$defopt, $options, $uncatopt);
        return $options;
    }
    
}
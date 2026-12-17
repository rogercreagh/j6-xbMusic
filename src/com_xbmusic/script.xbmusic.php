<?php
/*******
 * @package xbMusic
 * @filesource script.xbmusic.php
 * @version 0.1.3.1 14th December 2026
 * @author Roger C-O
 * @copyright Copyright (c) Roger Creagh-Osborne, 2026
 * @license GNU/GPLv3 http://www.gnu.org/licenses/gpl-3.0.html
 ******/

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\Filesystem\Folder;
use Joomla\Filesystem\Path;
use Joomla\CMS\Installer\Installer;
use Joomla\CMS\Installer\InstallerScript;
use Joomla\CMS\Table\Table;
use Joomla\CMS\Version;
use Joomla\Database\DatabaseInterface;

class Com_xbmusicInstallerScript extends InstallerScript
{
    /* Folders in /xbmusic-data to be created on install
     * also check on update and create if missing
     */
    protected $datafolders = [
        '/xbmusic-data/logs',
        '/xbmusic-data/export',
        '/xbmusic-data/azuracast/files',
        '/xbmusic-data/azuracast/history',        
        '/xbmusic-data/azuracast/playlists'];
    
    /* folders to create on install in /images
     * subfolders of albums for initial letter will be created on the fly
     */
    protected $imagefolders = [
        '/images/xbmusic/artwork/albums/',
        '/images/xbmusic/artwork/singles/',
        '/images/xbmusic/artists'
    ];
    
    /* default categories to create for each item type
     * manually create sub-categories as required
     */
    protected $cats = [
        array("title"=>"Uncategorised","description"=>"default fallback for xbMusic items"),
        array("title"=>"Albums","description"=>"default xbMusic Albums"),
        array("title"=>"Artists","description"=>"default xbMusic Artists"),
        array("title"=>"Playlists","description"=>"default for xbMusic Playlists"),
        array("title"=>"Songs","description"=>"default for xbMusic Songs"),
        array("title"=>"Tracks","description"=>"default for xbMusic Tracks")       
    ];
    
    /* default tags used as parents for tag groups
     * can be added to or removed manually in global config options
     */
    protected $tags = [
        array("title"=>"MusicGenres","description"=>"xbMusic tag group. Do not delete"),
        array("title"=>"Locations","description"=>"xbMusic tag group. Do not delete"),
        array("title"=>"Subjects","description"=>"xbMusic tag group. Do not delete"),
        array("title"=>"AlbumType","description"=>"xbMusic tag group. Do not delete"),
        array("title"=>"ArtistType","description"=>"xbMusic tag group. Do not delete")       
    ];
    
    /* Tags to preset as group tags for item types
     * Can be added to or removed manually in global config options
     */
    protected $taggroups = [
        "albumtagparents"=>['AlbumType'],
        "artisttagparents"=>['Locations','ArtistType'],
        "playlisttagparents"=>['Subjects'],
        "songtagparents"=>['Locations','Subjects'],
        "tracklisttagparents"=>['Locations','Subjects']        
    ];  
    
    /* Files to be deleted on this update
     * Edit the list at the next major version update
     * Comment out old lines adding version each files was deleted at
     * SITE or ADMIN will be replaced with the relevant path from JRoot
     * If a folder specified it will be deleted with all its contents
     */
    protected $redundantfiles = array(
//       'ADMIN/layouts/indgrp.php',    //deleted v0.1.3.4     
    ); 
    
    protected $jminver = '5.4'; //minimum acceptable version
    protected $jmaxver = '7.0'; //minimum unacceptable version
    protected $extension = 'com_xbmusic';
    protected $extname = 'xbMusic';
    protected $extslug = 'xbmusic';
    protected $ver = 'v1.2.3.4';
    protected $date = '32nd January 2024';
    protected $oldver = 'v1.2.3.4';
    protected $olddate = '32nd January 2024';
    protected $silent = false; //if true will hide message about deleting redundant files. Set true after 2nd update
    
    
    function preflight($type, $parent) {
        $jversion = new Version();
        $jverthis = $jversion->getShortVersion();
        if ((version_compare($jverthis, $this->jminver,'lt')) || (version_compare($jverthis, $this->jmaxver, 'ge'))) {
            throw new RuntimeException($this->extname.' requires Joomla version greater than '.$this->jminver. ' and less than '.$this->jmaxver.'. You have '.$jverthis);
            return false;
        }
        // if we are updating then get the old version and date from component xml before it gets overwritten.
        if ($type=='update') {
            $componentXML = Installer::parseXMLInstallFile(Path::clean(JPATH_ADMINISTRATOR . '/components/'.$this->extension.'/'.$this->extslug.'.xml'));
            $this->oldver = $componentXML['version'];
            $this->olddate = $componentXML['creationDate'];
            if(version_compare($this->oldver,'0.1.2.0')== -1) {
                //if existing version is less than 0.1.2.0 there will be critical database and code updates missing.
                throw new RuntimeException($this->extname.' v0.1.3+ requires xbMusic version at least 0.1.2.x in order to update. Please update to 0.1.2.x before proceeding');
                return false;                
            }
        }
    }
    
    function install($parent) {
    }
     
    function uninstall($parent) {
        //?also need to unistall com_xbmusic entries from ucm_content table and content_types table where (core_)type_alias like com_xbmusic%
        $app = Factory::getApplication();
        $message = 'Uninstalling '.$this->extname.' component v.'.$parent->getManifest()->version.' '.$parent->getManifest()->creationDate.'<br />';
        $params = ComponentHelper::getParams('com_xbmusic');
        $devmode = $params->get('devmode',0);
        $savedata = $params->get('savedata',0);
        if (($devmode == 0) || ($savedata == 0)) {  //we are deleting data and images          
            if ($this->uninstallData()) {
                $message .= ' ...xbMusic data tables deleted<br />';
            }
        } else {
            $message .= ' ...xbMusic data tables <b>NOT</b> deleted<br />';
            //we need to save the categories with different extension else they will be cleared
            $cnt = swapCatsExt('com_xbmusic','Xcom_xbmusicX');           
            if ($cnt>0) {
                $message .= $cnt.' xbMusic categories.extension renamed as "<b>X</b>com_xbmusic<b>X</b>". This enables old categories to be recovered on re-install<br />';
            }
            $message .= 'xbMusic entries in the contentitem_tag_map, content_types and ucm_content tables have not been removed. Tags should reappear after re-installing xbMusic.';
        }
        if (($devmode == 0) || ($params->get('savemusic',1)==0)) { 
            //need to first unlink any symlinked external folders or folder::delete fails
            $res = $this->remSymlinks('');
            if (!empty($res)) $message .= 'Symlinks removed: <code>'.implode(', ', $res).'</code><br />';
            if (Folder::delete(JPATH_ROOT.'/xbmusic')){
                $message .= ' ...<code>/xbmusic</code> folder and files deleted. NB SymLink targets have <b>NOT</b>> been touched<br />';
            } else {
                $err = 'Problem deleting <code>/xbmusic</code> - please check';
                $app->enqueueMessage($err,'Error');
            }
        } else {
            $message .= '<b>/xbMusic files</b> in <code>/xbmusic</code> have <b>NOT</b> been deleted.<br />';
        }           
        if (($devmode == 0) || ($params->get('saveimages',1)==0)) {
            $dest='/images/xbmusic';
            if (is_dir(JPATH_ROOT.$dest)) {
                if (Folder::delete(JPATH_ROOT.$dest)){
                    $message .= ' ...images <code>/images/xbmusic</code> folder deleted<br />';
                } else {
                    $err = 'Problem deleting xbMusic images folder <code>/images/music</code> - please check in Media manager';
                    $app->enqueueMessage($err,'Error');
                }
            }
        } else {
            $message .= '<b>/xbMusic image files</b> in <code>/images/xbmusic</code> have <b>NOT</b> been deleted.<br />';
        }            
        if (($devmode == 0) || ($params->get('savelogs',1)==0)) {
            $dest='/xbmusic-data';
            if (is_dir(JPATH_ROOT.$dest)) {
                if (Folder::delete(JPATH_ROOT.$dest)){
                    $message .= ' ...<code>/xbmusic-data</code> folder deleted<br />';
                } else {
                    $err = 'Problem deleting xbMusic Data folder <code>/xbmusic-data</code> - please check';
                    $app->enqueueMessage($err,'Error');
                }
            }
        } else {
            $message .= '<b><code>/xbmusic-data</code></b> files (logs &amp; playlists) have <b>NOT</b> been deleted.<br />';
        }
        $message .= 'NB Any tags created by xbMusic have <b>NOT</b> been removed as they may have been used by other components. This will include all tags under "Music Genres" and "Locations" as well as any others. Remove manually if no longer required.<br />';
            
        
        $app->enqueueMessage($message,'Info');
    }
    
    function update($parent) {
        
        $app = Factory::getApplication();
        $message = '';
        
        if (!empty($this->redundantfiles)) {
            $admin = '/administrator/components/com_xbmusic';
            $site ='/components/com_xbmusic';
             $message .= 'Removing redundant files<br />';
             foreach ($this->redundantfiles as $target) {
                if (substr($target, 0, 5) == 'ADMIN') $target = str_replace('ADMIN', $admin, $target);
                if (substr($target, 0, 4) == 'SITE') $target = str_replace('SITE', $site, $target);
                $target = JPATH_ROOT.$target;
                if (file_exists($target)) {
                    if (is_dir($target)) {
                        if (Folder::delete(JPATH_ROOT.$target)) {
//                        if ($this->rrmdir($target)) {
                            $message .= 'RMDIR ';
                        }
                    } else {
                        if (unlink($target)) {
                            $message .= 'DELETED ';
                        } else {
                            $message .= 'DELETE FAILED ';
                        }
                    }
                } else {
                    $message .= 'FILE NOT FOUND: ';
                }
                $message .= $target.'<br />';               
            }
        }
        if ($this->silent) $message = ''; 
        
        $cnt = $this->swapCatsExt('Xcom_xbmusicX','com_xbmusic');        
        if ($cnt>0) {
            $message .= $cnt.' xbMusic categories recovered from previous uninstall.<br />';
        }
        $message .= 'Data '.$this->createFolders($this->datafolders);
        $message .= 'Image '.$this->createFolders($this->imagefolders);
        
        if ($message !='') $app->enqueueMessage($message,'Info');
        
    }
    
    function postflight($type, $parent) {
        $app = Factory::getApplication();
        $manifest = $parent->getManifest();
        $ext_mess = '<div style="position: relative; margin: 15px 15px 15px -15px; padding: 1rem; border:solid 1px #444; border-radius: 6px;">';
        $message = '';
        if ($type == 'update') {
            //set message so that at least something is displayed if Joomla com_installed update bug not fixed
            $app->enqueueMessage('Updated '.$this->extname.' component from '.$this->oldver.' to v'.$manifest->version.' Please see <a href="index.php?option=com_xbmusic">Dashboard</a> for more info.');
            
            $ext_mess .= '<p><b>'.$this->extname.'</b> component has been updated from '.$this->oldver.' of '.$this->olddate;
            $ext_mess .= ' to v<b>'.$manifest->version.'</b> dated '.$manifest->creationDate.'</p>';
        }
        if (($type=='install') || ($type=='discover_install')) {
            $ext_mess .= '<h3>'.$this->extname.' component installed</h3>';
            $ext_mess .= '<p>version '.$manifest->version.' dated '.$manifest->creationDate.'</p>';
            $ext_mess .= '<p><b>Important</b> Before starting review &amp; set the component options&nbsp;&nbsp;';
            $ext_mess .=  '<a href="index.php?option=com_config&view=component&component='.$this->extension.'" class="btn btn-small btn-info" style="color:#fff;">'.$this->extname.' Options</a>';
            $db = Factory::getContainer()->get(DatabaseInterface::class);

            $this->createCats($this->cats);

            //create default top level tags
            $this->createTags($this->tags);
            
            //create xbmusic image folder. Check in case left after previous uninstal
            $message .= $this->createFolders($this->imagefolders);
            
            //create /xbmusic folder
            if (!file_exists(JPATH_ROOT.'/xbmusic')) {
                mkdir(JPATH_ROOT.'/xbmusic',0775);
                $message .= 'Music files folder <code>/xbmusic/</code> created.<br />';
            } else{
                $message .= 'Music files folder <code>/xbmusic/</code> already exists.<br />';
            }
            
            //create data folders
            $message .= $this->createFolders($this->datafolders);
            
            Factory::getApplication()->enqueueMessage($message,'Info');
        }
        if (($type=='install') || ($type=='discover_install') || ($type == 'update')) {
            $ext_mess .= '<p>For help and information see <a href="https://crosborne.co.uk/'.$this->extslug.'/doc" target="_blank" style="font-weight:bold; color:black;">www.crosborne.co.uk/'.$this->extslug.'/doc</a> ';
            $ext_mess .= 'or use Help button in <a href="index.php?option='.$this->extension.'" class="btn btn-small btn-info" style="color:#fff;">'.$this->extname.' Dashboard</a></p>';
            $ext_mess .= '</div>';
            echo $ext_mess;
        }
        return true;
    }
    
    public function createFolders(array $folders) {
        $mess = '';
        $newt = '';
        $exist = '';
        foreach ($folders as $folder) {
            if (!file_exists(JPATH_ROOT.$folder)) {
                mkdir(JPATH_ROOT.$folder,0775,true);
                $newt .= '<li><code>'.$folder.'</code></li>';
            } else{
                if (!$this->silent) $exist .= '<li><code>'.$folder.'</code></li>';
            }
        }
        if ($newt != '') $mess .= 'Folders created<ul>'.$newt.'</ul>';
        if ($exist != '') $mess .= 'Folders already existing<ul>'.$exist.'</ul>';
        return $mess;        
    }
    
    public function createCats(array $cats) {
        $db = Factory::getContainer()->get(DatabaseInterface::class);
//        $db = Factory::getDbo();
        $defcats = '{';
        $message = 'Creating categories and item defaults: ';
        $defcatmsg = 'Item default categories: ';
        $app  = Factory::getApplication();
        foreach ($cats as &$cat) {
            $cat['id'] = 0;
            $cat['extension'] = 'com_xbmusic';
            $cat['parent_id'] = 1;
            $cat['published'] = 1;
            $cat['language'] = "*";
            $model = $app->bootComponent('com_categories')
                ->getMVCFactory()
                ->createModel('Category', 'Administrator', ['ignore_request' => true]);
                $model->getState() ;
                $ok = $model->save($cat); // returns new category id on success
            if ($ok > 0) {
                $cat['id'] = $model->getState('category.id');;
                $message .= $cat['title'].' = '.$cat['id'].', ';
                if ($cat['title'] != 'Uncategorised') {
                    $defcats .= '"defcat_'.trim(strtolower($cat['title'])).'":"'.$cat['id'].'",';
                    $defcatmsg .= $cat['title'].' : '.$cat['id'].', ';                    
                }
            } else {
                $cat['id'] = 0;
                $message .= '<span style="color:red;">'.$cat['title'].' error</span>, ';
            }
        }
        $message =rtrim($message,', ').'<br />';
        $defcats = rtrim($defcats,',').'}';        
        $query = $db->getQuery(true);
        $query->update($db->quoteName('#__extensions'))
            ->set($db->quoteName('params') . " = '" . $defcats."'")
            ->where($db->quoteName('element') . ' = ' . $db->quote('com_xbmusic'));
        $db->setQuery($query)->execute();
        $message .= $defcatmsg;        
        $app->enqueueMessage($message);
        return $cats;
    }
    

    public function createTags(array $tags) {
        $mess = '';
        $newt = '';
        $exist = '';
        $errs = '';
        $db = Factory::getContainer()->get(DatabaseInterface::class);
//        $db = Factory::getDbo();
        $tagModel = Factory::getApplication()->bootComponent('com_tags')
            ->getMVCFactory()->createModel('Tag', 'Administrator', ['ignore_request' => true]);
        $query = $db->getQuery(true);
        foreach ($tags as &$tag) {
            $query->clear();
            $query->select('id')->from($db->quoteName('#__tags'))
            ->where('LOWER('.$db->quoteName('title').') ='.$db->quote(strtolower($tag['title'])));
            $db->setQuery($query);
            if (is_null($db->loadResult())) {
                $tag['id'] = 0;
                $tag['alias'] = strtolower($tag['title']);
                $tag['parent_id'] = 1;
                $tag['published'] = 1;
                $tag['language'] = '*';
                if (!$tagModel->save($tag)) {
                    $errs .= '<span style="color:red;">'.$tag['title'].' '.$tagModel->getError().'</span>, ';
                } else {
                    $tag['id'] = $tagModel->getState('tag.id');
                    $newt .= $tag['title'].' ('.$tagModel->getState('tag.id').'), ';
                }
            } else {
                $exist .= '<span style="color:green;">'.$tag['title'].' </span>, ';
            }
        }
        if ($newt != '') $mess .= 'Creating tags: '.$newt.'<br />';
        if ($exist != '') $mess .= 'Existing tags: '.$exist.'<br />';
        if ($errs != '') $mess .= 'Error: '.$errs.'<br />';
        Factory::getApplication()->enqueueMessage($mess);
        return $tags;
    }
    
    public function swapCatsExt(string $from, string $to) {
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true);
        $query->update('#__categories')
        ->set('extension='.$db->q($to))
        ->where('extension='.$db->q($from));
        $db->setQuery($query);
        $db->execute();
        return $db->getAffectedRows();
    }
    
    /**
     * @name createTag()
     * @desc function to create a tag with title, parent_tag_id, status, and optional description
     * @param assoc array $tagdata
     * @return boolean|int new (or existing) tagid of false in case of error
     */
    public function createTag(string $title, $parentid = 1, $desc = '' ) {
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true);
        $query->select('id')->from($db->quoteName('#__tags'))
        ->where('LOWER('.$db->quoteName('title').')='.$db->quote(strtolower($title)));
        $db->setQuery($query);
        $res = $db->loadResult();
        if ($res > 0) {
            return 'Tag '.$title.' already exists';
        }
        // doesnt already exist so set defaults for status & parent
        $tagdata = array('title'=>$title, 'published'=>1, 'parent_id'=>$parentid, 'language'=>'*', 'description'=>$desc);
        // Create new tag.
        $tagModel = Factory::getApplication()->bootComponent('com_tags')
            ->getMVCFactory()->createModel('Tag', 'Administrator', ['ignore_request' => true]);
         if (!$tagModel->save($tagdata)) {
                return '<span style="color:red;">'.$tagModel->getError().'</span>';
            } else {
                $tagdata['id'] = $tagModel->getState('tag.id');
                return $tagdata;
            }
            return '';
        }
        
        protected function uninstallData() {
            $message = '';
            $ret = true;
            $db = Factory::getContainer()->get(DatabaseInterface::class);;
            $db->setQuery('DROP TABLE IF EXISTS   
              `#__xbmusic_artistgroup`,
              `#__xbmusic_trackartist`,
              `#__xbmusic_trackplaylist`,
              `#__xbmusic_tracksong`,
              `#__xbmusic_albums`,
              `#__xbmusic_artists`,
              `#__xbmusic_azschedules`,
              `#__xbmusic_azplaylists`,
              `#__xbmusic_azstations`,
              `#__xbmusic_songs`,
              `#__xbmusic_tracks`,
              `#__xbmusic_userapikeys`,
              `#__xbmusic_aztrackhistory`
            ');
            $res = $db->execute();
            if ($res === false) {
                $message = 'Error deleting xbMusic tables, please check manually';
                Factory::getApplication()->enqueueMessage($message,'Error');
                $ret = false;
            }
            //need to clear the entries in the joomla tag map table
            $db->setQuery("DELETE FROM `#__contentitem_tag_map` WHERE `type_alias` LIKE '%xbmusic%'");
            $res = $db->execute();
            if ($res === false) {
                $message = 'Error clearing xbmusic from tag map, please check manually';
                Factory::getApplication()->enqueueMessage($message,'Error');
                $ret = false;
            }
            $db->setQuery("DELETE FROM `#__content_types` WHERE `type_alias` LIKE '%xbmusic%'");
            $res = $db->execute();
            if ($res === false) {
                $message = 'Error clearing xbmusic from content types, please check manually';
                Factory::getApplication()->enqueueMessage($message,'Error');
                $ret = false;
            }
            $db->setQuery("DELETE FROM `#__ucm_content` WHERE `core_type_alias` LIKE '%xbmusic%'");
            $res = $db->execute();
            if ($res === false) {
                $message = 'Error clearing xbmusic from ucm_content, please check manually';
                Factory::getApplication()->enqueueMessage($message,'Error');
                $ret = false;
            }
            
            return $ret;
        }

        public function remSymlinks($path = '') {
           if ($path=='') $path = JPATH_ROOT . '/xbmusic/*';
           $result = [];
           $folders = glob($path, GLOB_ONLYDIR);
           if (!empty($folders)) {
               foreach ($folders AS $folder) {
                   if (is_link($folder)) {
                       if (unlink($folder)) $result[] = $folder;
                   } else {
                       $result =  array_merge($result,$this->remSymlinks($folder.'/*'));
                   }
               }
           }
           return $result;
       }
  
       /**
        * @name rrmdir()
        * @desc recursively removes folder and all contents
        * @param string $dir full path to folder
        * @return boolean
        */
//        protected function rrmdir(string $dir) {
//            $dir = rtrim($dir, "/");
//            if (is_dir($dir)) {
//                $objects = scandir($dir);
//                foreach ($objects as $object) {
//                    if ($object != "." && $object != "..") {
//                        if (filetype($dir."/".$object) == "dir") {
//                            $this->rrmdir($dir."/".$object);
//                        } else {
//                            unlink($dir."/".$object);
//                        }
//                    }
//                }
//                reset($objects);
//                rmdir($dir);
//                return true;
//            }
//            return false;
//        }
       
       
}

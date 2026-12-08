# j6-xbMusic
Joomla component for a Music Library of mp3 files and Azuracast station media information and display.

xbMusic is not a streaming server, nor is it designed as a music player. Its primary function is the organisation, management ,and presentation of meta-data for a music library.

### Music Items

Information about tracks (files) in the library can be read from ID3 tags in the file and is stored in the xbMusic data tables within the Joomla database. Separate tables are linked for Tracks (the file), Songs (the music), Artists (the performer/s on the track), and Albums.

Once imported, the data can be edited and extended to add additional information in the admin interface. Changes to the ID3 data can be written back to the MP3. If a cover image is available in the ID3 data it is imported and used for album and track pictures.

On the front end views are available for lists of artists, albums, tracks and songs. In the beta versions these are pretty limited, although functional. The current development focus is on the admin back-end views.

### Azuracast

xbMusic can also be linked to an Azuracast radio streaming server using the Azuracast API. The music library can be shared with Azuracast, either by syncing to a local copy, or if the website is on the same server as Azuracast by symlinking to the media location. xbMusic can then be used both as a website for the station to replace the basic built-in Azuracast public pages, and for admin tasks like managing playlists and schedules.

### Installation

Follow the usual Joomla procedure for installing by downloading the latest release from GitHub 

[Latest Release](https://github.com/rogercreagh/j6-xbMusic/releases/latest)

Once you have installed the component visit the Options page and set at least the default category options before you create or import any data. You should also review the other options to familiarise yourself with the available settings.

### First Steps

By default you music files are expected to be found in whatever folder structure you like under `/xbmusic/`in the root of your installation. If you wish to link to an existing library outside the webspace then you can do this by creating a Symlink to the source in the `/xbmusic/`folder. Go to the DataMananger view in xbMusic and on the Files tab you will find a tool to create and delete symlinks for music.

Note that the webservice user (typically `www-data` ) must have read permissions from the server root down into the music location. In order to write back to music files it must also have write permissions. On linux systems the quick and dirty method is to set permissions to 777 for the entire music library and ensure that there is read access all the way down to it. Better is to add user `www-data` to the group for the user that owns the music library. and ensure permission are 77x.

Note that this is a security risk as you are giving the web server (Apache/nginx/whatever) write access to other areas on the server. Proceed with caution.  

Before going too far you might like to think about what categories and tags you will be using for items. MusicGenre tags will be created on the fly when you import tracks, 

### Data Structure

The basic items saved in the database are Tracks, Songs, Artists and Albums. It is worth understanding the relationship between these.

- A track may have 
  - one or more artists 
  - one or more songs (eg a medley)
  - no or one album (the same track on more than one album will appear as a duplicate)
  - be part of a 'song' with other tracks (eg a longer piece of music split across more than one tracks)
- An artist may appear
  - on more than one track
  - performing one or more songs
  - on none or more albums
  - may be an individual or a group of artists
  - if a group then some individual members may be linked to the group - especially if they have solo work as well or have belonged to other listed groups
- A song
  - may be performed on more than one track
  - may be performed by more than one artist
  - may appear on more than one album
  - may itself be a work with more than one songs (parts of a bigger work)
- An Album
  - will consist of more than one tracks with associated artists and songs
  - will have an album artist (eg "various" or the primary artist) as well as the track artists
  - will link to songs through the individual tracks

There are also linking tables for the many-to-many relationships and various other administrative tables.

### Categories & Tags

All of the items types may have Joomla categories and tags. Categories in Joomla are normally specific to one component (extension) and one item normally has one category within the component. 

xbMusic creates separate categories for each type of item, under which the admin may wish to define sub categories. Remember that an item can only have one category - so you might create sub-categories under "Tracks" for the original medium (78, 45single, EP, LP, CD, DVD), but it would make no sense to also have subcategories  for type of recording (live, studio, field) or vice versa since only one can be used at a time. That is what Tags are for.

Tags in Joomla cut across components, an item can be assigned any tag and any number of tags which has the potential for becoming massively cumbersome and hard to manage.

Clearly some tags might be appropriate only for articles, or only for music, or only for artists, whereas other might cut across item types within a component or across components.

Tags can be organised in a hierarchy which helps greatly but means you have to think carefully about how you will be using tags. To help with this xbMusic (and other CrOsborne components) introduce the concept of Tag Groups. A tag group is defined by a parent tag at the top level of the hierarchy and includes all of the child tags.

You can then, in the xbMusic configuration (Options view) choose which groups to use for specific item types. A group can be used for any number of items types, and, of course, an item can still be assigned tags elsewhere. But on the edit screen each group defined for an item gets a separate field for assigning tags.

For example Locations might be a tag group as might Music Genres. Then you might use the MusicGenres group for tracks and albums but perhaps not for songs or artists. Locations might be appropriate for Tracks, Songs and Artists but not so much for albums.  

#### Music Genres

Music genres present a particular problem since there is no universally agreed list of recognised genres and a particular work might best be described by two or more genres. In addition there is no agreement on whether the the genre should be "folk-rock" "folk/rock" "FolkRock" or whether "Jazz-Rock" is something different to "Rock-Jazz". And should "Folk-Rock" be part of a broader Folk set or a Rock set or both?

To add to the confusion although the ID3 spec for MP3 files allows for a track to be assigned more than one genre many systems will only use the first one they find and ignore the rest.

As you import data from ID3 tags xbMusic will attempt to rationalise the presentation of compound genres and give the option of breaking them into separate simpler genres. How this is done is specified in the component options.

### 

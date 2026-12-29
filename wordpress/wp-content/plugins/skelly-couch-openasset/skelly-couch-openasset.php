<?php

/**
 * Plugin Name:       Skelly + Couch – OpenAsset
 * Description:       It makes use of the data that the OpenAsset plugin downloads regarding the projects and team for this site. The official plugin is required to connect to the OpenAsset API.
 * Version:           0.15.5
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Author:            Pablo Rica
 * Author URI:        https://codigo.co.uk/team/pablo-rica
 *
 * Two plugins work together:
 * - "OpenAsset" (the official one, with the client's licence) connects and downloads projects, people and photos into
 *   post types of its own (oa-project, oa-employee) and the Media Library.
 * - This one reads that data. It works without the other (it just finds nothing) and doesn't depend on the theme.
 *
 * So far (0.15.5): protects the photos in use, hides the other plugin's post types and files from the website, links
 * projects and team members to their OpenAsset record, fills the linked projects' details, featured image,
 * sectors and awards, and the linked team members' role, text, photo and projects, creates the drafts of new ones, replaces the photos that changed in OpenAsset, and reports.
 */

namespace SkellyCouch\OpenAsset;

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Link to the OpenAsset record (its id), on projects and team members.
 * Never call it `openasset_id`: whenever any plugin is activated, the OpenAsset plugin turns every `project` post with
 * that field into one of its own.
 */
const LINK = '_sc_openasset_id';

/** Our post type => the OpenAsset plugin's */
const TYPES = ['project' => 'oa-project', 'member' => 'oa-employee'];

/** The OpenAsset plugin's post types */
const THEIR_TYPES = ['oa-project', 'oa-employee', 'oa-text-asset'];

foreach (['connector', 'usage', 'guard', 'links', 'values', 'sectors', 'awards', 'update', 'photos', 'team', 'roles', 'layout', 'drafts', 'log', 'report', 'menu'] as $file) {
    require_once __DIR__."/src/{$file}.php";
}

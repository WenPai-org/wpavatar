<?php
use PHPUnit\Framework\TestCase;
final class SecurityTest extends TestCase {
 protected function setUp(): void { $GLOBALS['wpavatar_test_options']=array(); $GLOBALS['wpavatar_settings_errors']=array(); $GLOBALS['wpavatar_test_user']=false; $GLOBALS['wpavatar_test_transients']=array(); $GLOBALS['wpavatar_test_scheduled']=array(); $GLOBALS['wpavatar_test_comments_by_id']=array(); $GLOBALS['wpavatar_test_http_calls']=array(); unset($GLOBALS['wpavatar_get_comments'], $GLOBALS['wpavatar_test_http_handler']); \WPAvatar\Cache::reset_prewarm_state(); }
 public function testCustomCdnValidation(): void {
  self::assertSame('cdn.example.com',wpavatar_sanitize_custom_cdn('CDN.Example.com.'));
  self::assertSame('',wpavatar_sanitize_custom_cdn('https://cdn.example.com/path'));
  self::assertSame('',wpavatar_sanitize_custom_cdn('127.0.0.1'));
  self::assertSame('',wpavatar_sanitize_custom_cdn('cdn.example.com:8443'));
 }
 public function testAvatarUrlAllowlist(): void {
  $GLOBALS['wpavatar_test_options']['wpavatar_cdn_type']='custom'; $GLOBALS['wpavatar_test_options']['wpavatar_custom_cdn']='cdn.example.com';
  self::assertTrue(wpavatar_is_allowed_avatar_url('https://cdn.example.com/avatar/abc'));
  self::assertFalse(wpavatar_is_allowed_avatar_url('http://cdn.example.com/avatar/abc'));
  self::assertFalse(wpavatar_is_allowed_avatar_url('https://cdn.example.com.evil.test/avatar/abc'));
  self::assertFalse(wpavatar_is_allowed_avatar_url('https://127.0.0.1/avatar/abc'));
 }
 public function testExactHostReplacement(): void {
  $url='https://evil.test/avatar/abc?next=www.gravatar.com';
  self::assertSame($url,\WPAvatar\Cravatar::replace_avatar_url($url));
  self::assertSame('https://cravatar.com/avatar/abc?s=96',\WPAvatar\Cravatar::replace_avatar_url('https://www.gravatar.com/avatar/abc?s=96'));
 }
 public function testHashUrlRebuild(): void {
  $hash=str_repeat('a',64);
  self::assertSame('https://cravatar.com/avatar/'.$hash.'?s=80&d=mp',\WPAvatar\Cravatar::get_avatar_url('https://secure.gravatar.com/avatar/'.$hash.'?s=80&d=mp','user@example.com'));
 }
 public function testCachePathConfinement(): void {
  self::assertSame(trailingslashit(WPAVATAR_CACHE_DIR),wpavatar_sanitize_cache_path('/etc/wpavatar'));
  self::assertSame(trailingslashit(WPAVATAR_CACHE_DIR),wpavatar_sanitize_cache_path('../escape'));
  self::assertSame(trailingslashit(WP_CONTENT_DIR.'/custom-cache'),wpavatar_sanitize_cache_path(WP_CONTENT_DIR.'/custom-cache'));
 }
 public function testCachePathRejectsSymlinkEscape(): void {
  wp_mkdir_p(WP_CONTENT_DIR);
  $outside=sys_get_temp_dir().'/wpavatar-outside-'.getmypid();
  $link=WP_CONTENT_DIR.'/linked-cache';
  if (is_link($link)) { unlink($link); }
  if (!is_dir($outside)) { mkdir($outside,0777,true); }
  if (!function_exists('symlink') || !symlink($outside,$link)) {
   if (is_dir($outside)) { rmdir($outside); }
   self::markTestSkipped('Symbolic links are unavailable in this environment.');
  }
  try {
   self::assertSame(
    trailingslashit(WPAVATAR_CACHE_DIR),
    wpavatar_sanitize_cache_path($link.'/avatars')
   );
  } finally {
   unlink($link);
   rmdir($outside);
  }
 }
 public function testCacheFilenameValidation(): void {
  self::assertSame('',\WPAvatar\Cache::get_cache_path('../escape',96));
  self::assertStringEndsWith(str_repeat('b',64).'-512.jpg',\WPAvatar\Cache::get_cache_path(str_repeat('b',64),99999));
 }
 public function testRemoteCacheRejectsUnapprovedUrl(): void {
  self::assertFalse(\WPAvatar\Cache::cache_remote_avatar('https://127.0.0.1/secret',WPAVATAR_CACHE_DIR.'/x.jpg'));
 }
 public function testCachedAvatarUsesRealSrcInsteadOfOnerrorFallback(): void {
  $email='cache@example.com';
  $path=\WPAvatar\Cache::get_cache_path(hash('sha256',$email),51);
  file_put_contents($path,'cached');
  $avatar='<img onerror="this.src=\'https://fallback.example/avatar.png\'" src="https://cravatar.com/avatar/abc?s=51&amp;d=mm">';
  $result=\WPAvatar\Cache::serve_cached_avatar($avatar,$email,51,'','');
  self::assertStringContainsString('onerror="this.src=\'https://fallback.example/avatar.png\'"',$result);
  self::assertStringContainsString('src="https://example.test/wp-content/uploads/cravatar/'.hash('sha256',$email).'-51.jpg"',$result);
  unlink($path);
 }
 public function testCachedAvatarRewritesLocal2xSrcsetAndPreventsRemoteLeak(): void {
  $email='retina@example.com';
  $hash=hash('sha256',$email);
  $path1x=\WPAvatar\Cache::get_cache_path($hash,28);
  $path2x=\WPAvatar\Cache::get_cache_path($hash,56);
  file_put_contents($path1x,'img-1x');
  file_put_contents($path2x,'img-2x');
  $avatar='<img alt="" src="https://cravatar.com/avatar/'.$hash.'?s=28&amp;d=mm&amp;r=g" srcset="https://cravatar.com/avatar/'.$hash.'?s=56&amp;d=mm&amp;r=g 2x" class="avatar avatar-28 photo" height="28" width="28" />';
  $result=\WPAvatar\Cache::serve_cached_avatar($avatar,$email,28,'','');
  self::assertStringContainsString('src="https://example.test/wp-content/uploads/cravatar/'.$hash.'-28.jpg"',$result);
  self::assertStringContainsString('srcset="https://example.test/wp-content/uploads/cravatar/'.$hash.'-56.jpg 2x"',$result);
  self::assertStringNotContainsString('cravatar.com',$result);
  unlink($path1x);
  unlink($path2x);
 }
 public function testCachedAvatarStripsUncachedRemote2xSrcset(): void {
  $email='retina-miss@example.com';
  $hash=hash('sha256',$email);
  $path1x=\WPAvatar\Cache::get_cache_path($hash,28);
  $path2x=\WPAvatar\Cache::get_cache_path($hash,56);
  if (file_exists($path2x)) { unlink($path2x); }
  file_put_contents($path1x,'img-1x');
  $avatar='<img alt="" src="https://cravatar.com/avatar/'.$hash.'?s=28&amp;d=mm&amp;r=g" srcset="https://cravatar.com/avatar/'.$hash.'?s=56&amp;d=mm&amp;r=g 2x" class="avatar avatar-28 photo" height="28" width="28" />';
  $result=\WPAvatar\Cache::serve_cached_avatar($avatar,$email,28,'','');
  self::assertStringContainsString('src="https://example.test/wp-content/uploads/cravatar/'.$hash.'-28.jpg"',$result);
  self::assertStringNotContainsString('srcset=',$result);
  self::assertStringNotContainsString('cravatar.com',$result);
  unlink($path1x);
 }
 public function testCachedAvatarPreservesLocalSrcsetWhileStrippingRemoteCandidate(): void {
  $email='mixed-srcset@example.com';
  $hash=hash('sha256',$email);
  $path1x=\WPAvatar\Cache::get_cache_path($hash,28);
  $path2x=\WPAvatar\Cache::get_cache_path($hash,56);
  if (file_exists($path2x)) { unlink($path2x); }
  file_put_contents($path1x,'img-1x');
  $avatar='<img src="https://cravatar.com/avatar/'.$hash.'?s=28&amp;d=mm" srcset="https://example.test/wp-content/uploads/custom-1x.jpg 1x, https://cravatar.com/avatar/'.$hash.'?s=56&amp;d=mm 2x" />';
  $result=\WPAvatar\Cache::serve_cached_avatar($avatar,$email,28,'','');
  self::assertStringContainsString('srcset="https://example.test/wp-content/uploads/custom-1x.jpg 1x"',$result);
  self::assertStringNotContainsString('cravatar.com',$result);
  unlink($path1x);
 }
 public function testCachedAvatarRejectsLookalikeHost(): void {
  $avatar='<img src="https://cravatar.com.evil.test/avatar/abc">';
  self::assertSame($avatar,\WPAvatar\Cache::serve_cached_avatar($avatar,'user@example.com',96,'',''));
 }
 public function testMarketingPreviewPaginatesForDistinctCommenters(): void {
  $GLOBALS['wpavatar_get_comments']=static function(array $args): array {
   if (0===$args['offset']) {
    return array_fill(0,20,(object)array('comment_author_email'=>'repeat@example.com','comment_author'=>'Repeat'));
   }
   if (20===$args['offset']) {
    return array((object)array('comment_author_email'=>'second@example.com','comment_author'=>'Second'));
   }
   return array();
  };
  $result=\WPAvatar\Marketing::generate_preview('square',40,2);
  self::assertStringContainsString('[avatar:repeat@example.com]',$result);
  self::assertStringContainsString('[avatar:second@example.com]',$result);
  self::assertSame(2,substr_count($result,'[avatar:'));
 }
 public function testOutputEscaping(): void {
  $GLOBALS['wpavatar_test_options']['wpavatar_seo_alt']='%s avatar'; $GLOBALS['wpavatar_test_options']['wpavatar_fallback_mode']=false;
  $GLOBALS['wpavatar_test_user']=(object)array('ID'=>7,'display_name'=>'x" onerror="alert(1)');
  $avatar=\WPAvatar\Cravatar::add_seo_alt('<img src="x" alt="old">',7,96,'','');
  self::assertStringContainsString('&quot;',$avatar);
  self::assertSame('<b>x&quot; onerror=&quot;alert(1)</b>',\WPAvatar\Shortcode::render_username(array('user_id'=>7,'before'=>'<b>','after'=>'</b>')));
 }
 public function testDisabledMissingPostFieldsPreserveStoredOptions(): void {
  $custom_dir = WP_CONTENT_DIR . '/custom-preserved-cache';
  $GLOBALS['wpavatar_test_options']['wpavatar_cache_expire']    = 14;
  $GLOBALS['wpavatar_test_options']['wpavatar_cache_path']      = $custom_dir;
  $GLOBALS['wpavatar_test_options']['wpavatar_fallback_avatar'] = 'wapuu-china';
  $GLOBALS['wpavatar_test_options']['wpavatar_timeout']         = 12;

  $orig_post = $_POST;
  $_POST     = array(
   'option_page'            => 'wpavatar_delivery',
   'wpavatar_enable_cache'  => '0',
   'wpavatar_fallback_mode' => '0',
  );
  try {
   self::assertSame( 14, wpavatar_sanitize_cache_expire( null ) );
   self::assertSame( trailingslashit( $custom_dir ), wpavatar_sanitize_cache_path( null ) );
   self::assertSame( 'wapuu-china', wpavatar_sanitize_fallback_avatar( null ) );
   self::assertSame( 12, wpavatar_sanitize_timeout( null ) );
  } finally {
   $_POST = $orig_post;
  }
 }
 public function testServeCachedAvatarPerformsZeroSyncHttpOnMiss(): void {
  $email  = 'miss-no-sync-http@example.com';
  $hash   = hash( 'sha256', $email );
  $path1x = \WPAvatar\Cache::get_cache_path( $hash, 64 );
  if ( file_exists( $path1x ) ) {
   unlink( $path1x );
  }
  $avatar = '<img src="https://cravatar.com/avatar/' . $hash . '?s=64&amp;d=mm" srcset="https://cravatar.com/avatar/' . $hash . '?s=128&amp;d=mm 2x" />';
  $result = \WPAvatar\Cache::serve_cached_avatar( $avatar, $email, 64, '', '' );
  self::assertSame( $avatar, $result );
  self::assertFalse( file_exists( $path1x ) );
 }
 public function testFallbackOnerrorRemovesSrcsetAndGuardsEmptyCommentAuthor(): void {
  $GLOBALS['wpavatar_test_options']['wpavatar_seo_alt']         = '%s的头像';
  $GLOBALS['wpavatar_test_options']['wpavatar_fallback_mode']   = 1;
  $GLOBALS['wpavatar_test_options']['wpavatar_fallback_avatar'] = 'default';
  $comment = (object) array( 'comment_author_email' => 'anon@example.com', 'comment_author' => '   ' );
  $avatar  = \WPAvatar\Cravatar::add_seo_alt( '<img src="https://cravatar.com/avatar/abc" srcset="https://cravatar.com/avatar/abc?s=192 2x" alt="old">', $comment, 96, '', '' );
  self::assertStringContainsString( "this.onerror=null;this.removeAttribute('srcset');this.src=", $avatar );
  self::assertStringContainsString( "alt='用户头像'", $avatar );
  self::assertStringNotContainsString( "alt='的头像'", $avatar );
 }
 public function testAddSeoAltPreventsPregBackreferenceInjection(): void {
  $GLOBALS['wpavatar_test_options']['wpavatar_seo_alt']       = '%s的头像';
  $GLOBALS['wpavatar_test_options']['wpavatar_fallback_mode'] = false;

  $comment = (object) array(
   'comment_author_email' => 'attacker@example.com',
   'comment_author'       => 'Alice $1 data-x=1 y=$1 $0 \\1 ${1}',
  );
  $img = "<img alt='' src='https://cravatar.com/avatar/abc' class='avatar' />";
  $out = \WPAvatar\Cravatar::add_seo_alt( $img, $comment, 96, '', '' );

  self::assertSame(
   "<img alt='Alice \$1 data-x=1 y=\$1 \$0 \\1 \${1}的头像' src='https://cravatar.com/avatar/abc' class='avatar' />",
   $out
  );

  $GLOBALS['wpavatar_test_user'] = (object) array(
   'ID'           => 9,
   'display_name' => 'Bob $1 onclick=alert(1) $0 \\1',
  );
  $out_user = \WPAvatar\Cravatar::add_seo_alt( '<img alt="" src="https://cravatar.com/avatar/abc" />', 9, 96, '', '' );
  self::assertSame(
   "<img alt='Bob \$1 onclick=alert(1) \$0 \\1的头像' src=\"https://cravatar.com/avatar/abc\" />",
   $out_user
  );
 }
 public function testGetAvatarUrlDoesNotHijackNonGravatarLocalAvatar(): void {
  $hash      = str_repeat( 'c', 32 );
  $local_url = 'https://site.example.com/wp-content/uploads/avatar/' . $hash . '.png?s=96';
  self::assertSame( $local_url, \WPAvatar\Cravatar::get_avatar_url( $local_url, 'user@example.com' ) );
 }
 public function testCachePathRejectsTrailingDotDotAndForbiddenRoots(): void {
  self::assertSame( trailingslashit( WPAVATAR_CACHE_DIR ), wpavatar_sanitize_cache_path( 'uploads/nonexistent/..' ) );
  self::assertSame( trailingslashit( WPAVATAR_CACHE_DIR ), wpavatar_sanitize_cache_path( WP_CONTENT_DIR ) );
  self::assertSame( trailingslashit( WPAVATAR_CACHE_DIR ), wpavatar_sanitize_cache_path( WP_CONTENT_DIR . '/uploads' ) );
  self::assertSame( trailingslashit( WPAVATAR_CACHE_DIR ), wpavatar_sanitize_cache_path( WP_CONTENT_DIR . '/themes' ) );
  self::assertSame( trailingslashit( WPAVATAR_CACHE_DIR ), wpavatar_sanitize_cache_path( WP_CONTENT_DIR . '/plugins' ) );
 }
 public function testPurgeDirectoryProtectsUserMediaAndCleansStaleLocks(): void {
  $dir = WP_CONTENT_DIR . '/uploads/cravatar-purge-test';
  wp_mkdir_p( $dir );
  $hash          = str_repeat( 'd', 64 );
  $expired_cache = $dir . '/' . $hash . '-96.jpg';
  $fresh_cache   = $dir . '/' . $hash . '-192.jpg';
  $user_photo    = $dir . '/holiday-photo.jpg';
  $stale_lock    = $dir . '/' . $hash . '-96.jpg.lock';
  $fresh_lock    = $dir . '/' . $hash . '-192.jpg.lock';

  file_put_contents( $expired_cache, 'old-avatar' );
  file_put_contents( $fresh_cache, 'new-avatar' );
  file_put_contents( $user_photo, 'user-media' );
  file_put_contents( $stale_lock, '' );
  file_put_contents( $fresh_lock, '' );
  touch( $expired_cache, time() - 10 * DAY_IN_SECONDS );
  touch( $user_photo, time() - 10 * DAY_IN_SECONDS );
  touch( $stale_lock, time() - 300 );

  try {
   $deleted = \WPAvatar\Cache::purge_directory( $dir, time() - 7 * DAY_IN_SECONDS );
   self::assertSame( 1, $deleted );
   self::assertFalse( file_exists( $expired_cache ) );
   self::assertTrue( file_exists( $fresh_cache ) );
   self::assertTrue( file_exists( $user_photo ) );
   self::assertFalse( file_exists( $stale_lock ) );
   self::assertTrue( file_exists( $fresh_lock ) );
  } finally {
   foreach ( array( $expired_cache, $fresh_cache, $user_photo, $stale_lock, $fresh_lock ) as $f ) {
    if ( file_exists( $f ) ) {
     unlink( $f );
    }
   }
   @rmdir( $dir );
  }
 }
 public function testCommentAndProfileHooksUseAsyncPrewarmQueue(): void {
  $GLOBALS['wpavatar_test_options']['wpavatar_enable_cache']   = true;
  $GLOBALS['wpavatar_test_options']['wpavatar_shortcode_size'] = 64;

  $GLOBALS['wpavatar_test_comments_by_id'][42] = (object) array(
   'comment_author_email' => 'commenter@example.com',
  );
  \WPAvatar\Cache::cache_comment_avatar( 42, 1 );

  $queue = $GLOBALS['wpavatar_test_transients'][ \WPAvatar\Cache::PREWARM_QUEUE_TRANSIENT ] ?? array();
  $hash1 = hash( 'sha256', 'commenter@example.com' );
  self::assertArrayHasKey( $hash1 . '-64', $queue );
  self::assertArrayHasKey( $hash1 . '-128', $queue );

  $GLOBALS['wpavatar_test_user'] = (object) array(
   'ID'         => 11,
   'user_email' => 'member@example.com',
  );
  \WPAvatar\Cache::cache_user_avatar( 11 );

  $queue = $GLOBALS['wpavatar_test_transients'][ \WPAvatar\Cache::PREWARM_QUEUE_TRANSIENT ] ?? array();
  $hash2 = hash( 'sha256', 'member@example.com' );
  self::assertArrayHasKey( $hash2 . '-64', $queue );
  self::assertArrayHasKey( $hash2 . '-128', $queue );
  self::assertCount( 0, $GLOBALS['wpavatar_test_http_calls'] );
 }
 public function testStaleLockRecoveryInCacheRemoteAvatar(): void {
  $dir = WP_CONTENT_DIR . '/uploads/cravatar-lock-test';
  wp_mkdir_p( $dir );
  $hash = str_repeat( 'e', 64 );
  $dest = $dir . '/' . $hash . '-96.jpg';
  $lock = $dest . '.lock';
  $url  = 'https://cravatar.com/avatar/' . $hash . '?s=96&d=mm';

  file_put_contents( $lock, '' );
  try {
   self::assertFalse( \WPAvatar\Cache::cache_remote_avatar( $url, $dest ) );
   self::assertCount( 0, $GLOBALS['wpavatar_test_http_calls'] );
   self::assertTrue( file_exists( $lock ) );

   touch( $lock, time() - 300 );
   self::assertFalse( \WPAvatar\Cache::cache_remote_avatar( $url, $dest ) );
   self::assertCount( 1, $GLOBALS['wpavatar_test_http_calls'] );
   self::assertFalse( file_exists( $lock ) );
  } finally {
   foreach ( array( $dest, $lock ) as $f ) {
    if ( file_exists( $f ) ) {
     unlink( $f );
    }
   }
   @rmdir( $dir );
  }
 }
}

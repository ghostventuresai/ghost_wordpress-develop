<?php

/**
 * Tests for the `wp_delete_attachment_animated_gif_video()` function and
 * its helper `wp_get_attachment_animated_gif_companion_path()`.
 *
 * @group media
 * @covers ::wp_delete_attachment_animated_gif_video
 * @covers ::wp_get_attachment_animated_gif_companion_path
 */
class Tests_Media_wpDeleteAttachmentAnimatedGifVideo extends WP_UnitTestCase {

	public function tear_down() {
		$this->remove_added_uploads();

		parent::tear_down();
	}

	/**
	 * Creates a GIF attachment plus on-disk video + poster companions, and
	 * records the companion basenames under the attachment metadata as the
	 * sideload route does.
	 *
	 * @param bool $with_poster Whether to also create the poster companion.
	 * @return array{0:int,1:string,2:?string} [ attachment_id, video_path, poster_path ]
	 */
	private function create_gif_attachment_with_companions( $with_poster = true ) {
		$attachment_id = $this->factory->attachment->create_upload_object( DIR_TESTDATA . '/images/canola.jpg' );

		$dir        = dirname( get_attached_file( $attachment_id, true ) );
		$video_name = 'animated-' . wp_generate_password( 6, false ) . '.mp4';
		$video_path = $dir . '/' . $video_name;
		file_put_contents( $video_path, 'video' );

		$metadata                   = wp_get_attachment_metadata( $attachment_id, true );
		$metadata                   = is_array( $metadata ) ? $metadata : array();
		$metadata['animated_video'] = $video_name;

		$poster_path = null;
		if ( $with_poster ) {
			$poster_name = 'poster-' . wp_generate_password( 6, false ) . '.jpg';
			$poster_path = $dir . '/' . $poster_name;
			file_put_contents( $poster_path, 'poster' );
			$metadata['animated_video_poster'] = $poster_name;
		}

		wp_update_attachment_metadata( $attachment_id, $metadata );

		return array( $attachment_id, $video_path, $poster_path );
	}

	/**
	 * The companion path is rebuilt from the attachment's own directory plus
	 * the recorded basename.
	 *
	 * @ticket 64915
	 */
	public function test_companion_path_resolves_inside_attachment_directory() {
		list( $attachment_id, $video_path, $poster_path ) = $this->create_gif_attachment_with_companions();

		$this->assertSame(
			$video_path,
			wp_get_attachment_animated_gif_companion_path( $attachment_id, 'animated_video' )
		);
		$this->assertSame(
			$poster_path,
			wp_get_attachment_animated_gif_companion_path( $attachment_id, 'animated_video_poster' )
		);
	}

	/**
	 * Only the basename of the recorded value is trusted, so a path traversal
	 * in the metadata cannot escape the attachment's directory.
	 *
	 * @ticket 64915
	 */
	public function test_companion_path_ignores_directory_traversal() {
		$attachment_id = $this->factory->attachment->create_upload_object( DIR_TESTDATA . '/images/canola.jpg' );
		$dir           = dirname( get_attached_file( $attachment_id, true ) );

		$metadata                   = wp_get_attachment_metadata( $attachment_id, true );
		$metadata['animated_video'] = '../../evil.mp4';
		wp_update_attachment_metadata( $attachment_id, $metadata );

		$this->assertSame(
			$dir . '/evil.mp4',
			wp_get_attachment_animated_gif_companion_path( $attachment_id, 'animated_video' )
		);
	}

	/**
	 * @ticket 64915
	 */
	public function test_companion_path_is_null_without_companion() {
		$attachment_id = $this->factory->attachment->create_upload_object( DIR_TESTDATA . '/images/canola.jpg' );

		$this->assertNull(
			wp_get_attachment_animated_gif_companion_path( $attachment_id, 'animated_video' )
		);
	}

	/**
	 * @ticket 64915
	 */
	public function test_companion_path_is_null_when_metadata_is_not_a_string() {
		$attachment_id = $this->factory->attachment->create_upload_object( DIR_TESTDATA . '/images/canola.jpg' );

		$metadata                   = wp_get_attachment_metadata( $attachment_id, true );
		$metadata['animated_video'] = array( 'file' => 'should-not-delete.mp4' );
		wp_update_attachment_metadata( $attachment_id, $metadata );

		$this->assertNull(
			wp_get_attachment_animated_gif_companion_path( $attachment_id, 'animated_video' )
		);
	}

	/**
	 * Both the converted video and the poster are removed when the
	 * attachment is deleted.
	 *
	 * @ticket 64915
	 */
	public function test_deletes_companion_files_on_attachment_delete() {
		list( $attachment_id, $video_path, $poster_path ) = $this->create_gif_attachment_with_companions();

		$this->assertFileExists( $video_path, 'Test fixture video should be on disk.' );
		$this->assertFileExists( $poster_path, 'Test fixture poster should be on disk.' );

		wp_delete_attachment( $attachment_id, true );

		$this->assertFileDoesNotExist( $video_path, 'Converted video should be deleted alongside the attachment.' );
		$this->assertFileDoesNotExist( $poster_path, 'Poster should be deleted alongside the attachment.' );
	}

	/**
	 * Only the video companion is removed when only it is recorded
	 * (transparent GIFs have no poster).
	 *
	 * @ticket 64915
	 */
	public function test_deletes_only_video_when_no_poster_recorded() {
		list( $attachment_id, $video_path ) = $this->create_gif_attachment_with_companions( false );

		$this->assertFileExists( $video_path, 'Test fixture video should be on disk.' );

		wp_delete_attachment( $attachment_id, true );

		$this->assertFileDoesNotExist( $video_path, 'Converted video should be deleted alongside the attachment.' );
	}

	/**
	 * @ticket 64915
	 */
	public function test_noop_when_no_companion_metadata() {
		$attachment_id = $this->factory->attachment->create_upload_object( DIR_TESTDATA . '/images/canola.jpg' );

		$metadata = wp_get_attachment_metadata( $attachment_id, true );
		$this->assertArrayNotHasKey( 'animated_video', $metadata );
		$this->assertArrayNotHasKey( 'animated_video_poster', $metadata );

		// Should not raise even though the hook fires.
		wp_delete_attachment( $attachment_id, true );

		$this->assertNull( get_post( $attachment_id ) );
	}
}

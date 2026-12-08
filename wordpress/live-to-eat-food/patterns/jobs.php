<?php
/**
 * Title: Local jobs
 * Slug: live-to-eat-food/jobs
 * Categories: ltef-sections
 * Inserter: no
 */
$u = function ( $p ) {
	return esc_url( home_url( $p ) );
};
?>
<!-- wp:group {"tagName":"section","className":"is-style-sheet","backgroundColor":"butter","layout":{"type":"constrained","contentSize":"1240px"}} -->
<section class="wp-block-group is-style-sheet has-butter-background-color has-background">
<!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading">Local jobs</h1>
<!-- /wp:heading -->
<!-- wp:paragraph {"className":"is-style-lede"} -->
<p class="is-style-lede">Jobs at local businesses around Worcester and Central Mass, from restaurants and cafés to shops, salons and offices. Posted by the businesses themselves.</p>
<!-- /wp:paragraph -->
</section>
<!-- /wp:group -->
<!-- wp:group {"tagName":"section","className":"is-style-sheet","backgroundColor":"vinyl","layout":{"type":"constrained","contentSize":"1240px"}} -->
<section class="wp-block-group is-style-sheet has-vinyl-background-color has-background">
<!-- wp:heading {"level":2,"anchor":"h-open"} -->
<h2 id="h-open" class="wp-block-heading">Hiring now</h2>
<!-- /wp:heading -->
<!-- wp:ltef/jobs /-->
</section>
<!-- /wp:group -->
<!-- wp:group {"tagName":"section","className":"is-style-sheet","backgroundColor":"pistachio","anchor":"post-job","layout":{"type":"constrained","contentSize":"1240px"}} -->
<section id="post-job" class="wp-block-group is-style-sheet has-pistachio-background-color has-background">
<!-- wp:group {"className":"two"} -->
<div class="wp-block-group two"><!-- wp:group -->
<div class="wp-block-group">
<!-- wp:heading {"level":2,"anchor":"h-post"} -->
<h2 id="h-post" class="wp-block-heading">Hiring?</h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>Post the job, the hours and how to apply. A job post is [ltef_price key="job_post"] a month and is labeled as a paid post. It goes up once we’ve checked the business is real.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->

<!-- wp:ltef/submit-form {"form":"job"} /--></div>
<!-- /wp:group -->
</section>
<!-- /wp:group -->

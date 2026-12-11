<?php get_header(); ?>
<div style="max-width:900px;margin:120px auto 80px;padding:0 40px;font-family:var(--font-body);color:var(--color-dark);">
    <?php if (have_posts()): ?>
        <?php while (have_posts()): the_post(); ?>
            <h1><?php the_title(); ?></h1>
            <div><?php the_content(); ?></div>
        <?php endwhile; ?>
    <?php else: ?>
        <p>No se ha encontrado el contenido.</p>
    <?php endif; ?>
</div>
<?php get_footer(); ?>

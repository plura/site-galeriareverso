/**
 * Homepage intro slider: a Swiper hero with a synced thumbnail strip, a shop-grid slide and an
 * animated logo slide. Slides are rendered by index.php; this adds the Swiper classes and behaviour.
 */

import animateIntro from './animations/intro.js';
import shopSlider from './shop.js';

// Sets data-* attributes on an element, if it exists.
const setatts = (el, params) => Object.entries(params).forEach(([key, value]) => el?.setAttribute(`data-${key}`, value));

const slides = document.querySelectorAll('.rg-intro-slider .swiper-wrapper > :is(.swiper-slide, .plura-wp-post)');
const thumbs = document.querySelectorAll('.rg-intro-slider-thumbs .swiper-wrapper > :is(.swiper-slide, .plura-wp-post)');

// The intro slide is static HTML, the rest are plugin posts: both need Swiper's slide class.
slides.forEach(slide => slide.classList.add('swiper-slide', 'rg-intro-slide'));
thumbs.forEach(thumb => thumb.classList.add('swiper-slide'));

// Parallax depth per layer: the title moves most, breadcrumbs least
slides.forEach(slide => {

	setatts(slide.querySelector('.plura-wp-title'), { 'swiper-parallax': -400 });
	setatts(slide.querySelector('.rg-datetime'), { 'swiper-parallax': -200 });
	setatts(slide.querySelector('.plura-wp-breadcrumbs'), { 'swiper-parallax': -100 });

});


const swiper = new Swiper('.rg-intro-slider', {
	a11y: true,
	navigation: {
		nextEl: '.rg-intro-slider-next',
		prevEl: '.rg-intro-slider-prev',
	},
	parallax: true,
	slidesPerView: 1,
	speed: 2000,
});


const swiper_thumbs = new Swiper('.rg-intro-slider-thumbs', {
	slidesPerView: 'auto',
	slideToClickedSlide: true,
	spaceBetween: 20,
	speed: 2000,
	centeredSlides: true
});


// Two-way sync: moving either slider moves the other
swiper.controller.control = swiper_thumbs;
swiper_thumbs.controller.control = swiper;


// Turn the shop slide's posts into their own nested grid slider
const shopIndex = swiper.slides.findIndex(slide => slide.dataset.slideType === 'shop');
const shopSwiper = shopSlider(swiper.slides[shopIndex]?.querySelector('.plura-wp-posts[data-type="rg_object"]'));


// Only the intro slide (logo) is animated: plays when active, reverses when left.
const introIndex = swiper.slides.findIndex(slide => slide.dataset.slideType === 'intro');

const introTl = gsap.timeline({
	paused: true,
	defaults: { ease: "power2.out", duration: 0.6 }
});

animateIntro(introTl);

const syncIntro = () => {
	if (swiper.realIndex === introIndex) {
		introTl.play();
	} else if (introTl.progress() > 0 && !introTl.reversed()) {
		introTl.reverse();
	}
};

// The shop items animate in while the shop slide is active (see style.css); the CSS delay default applies
const syncShop = () => {
	if (!shopSwiper) return;

	const active = swiper.realIndex === shopIndex;

	if (active) shopSwiper.el.style.removeProperty('--shop-enter-delay');

	shopSwiper.el.classList.toggle('is-shown', active);
};

// realIndexChange, not slideChangeTransitionStart: when a thumb click drives this slider through the
// controller, the latter fires while realIndex is still the previous slide.
swiper.on('realIndexChange', () => {
	syncIntro();
	syncShop();
});

// Once the shop slide is out of sight, rewind its grid to the first page for the next visit
swiper.on('slideChangeTransitionEnd', () => {
	if (swiper.realIndex !== shopIndex) shopSwiper?.slideTo(0, 0);
});

syncIntro();
syncShop();

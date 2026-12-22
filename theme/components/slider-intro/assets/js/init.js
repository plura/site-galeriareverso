import animateIntro from './animations/intro.js';
import shopSlider from './shop.js';

const setatts = (el, params) => Object.entries(params).forEach(([key, value]) => el?.setAttribute(`data-${key}`, value));

const slides = document.querySelectorAll('.rg-intro-slider .swiper-wrapper > :is(.swiper-slide, .plura-wp-post)');
const thumbs = document.querySelectorAll('.rg-intro-slider-thumbs .swiper-wrapper > :is(.swiper-slide, .plura-wp-post)');

slides.forEach(slide => slide.classList.add('swiper-slide', 'rg-intro-slide'));
thumbs.forEach(thumb => thumb.classList.add('swiper-slide'));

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


swiper.controller.control = swiper_thumbs;
swiper_thumbs.controller.control = swiper;


swiper.slides.forEach(slide => {

	if (slide.dataset.slideType === 'shop') shopSlider(slide.querySelector('.plura-wp-posts[data-type="rg_object"]'));

});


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

swiper.on('slideChangeTransitionStart', syncIntro);

syncIntro();

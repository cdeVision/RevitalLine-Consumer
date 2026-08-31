///////////////////////////////////////////
// Include modules
// npm install gulp browser-sync gulp-sass sass gulp-plumber gulp-notify gulp-autoprefixer --save-dev
// npm update
// npm install (to install modules)
///////////////////////////////////////////


const gulp = require('gulp');
const sass = require('gulp-sass')(require('sass'));
const browserSync = require('browser-sync').create();
const autoprefixer = require('gulp-autoprefixer');

const plumber = require('gulp-plumber');
const notify = require('gulp-notify');

// Autoprefixer options
const autoprefixerOptions = {
    overrideBrowserslist: ['last 2 versions', '>5%']
};

gulp.task('sass', function () {
    return gulp
        .src('sass/*style.scss')
        .pipe(plumber({ errorHandler: function(err) {
            notify.onError({
                title: "Gulp error in " + err.plugin,
                message:  err.toString()
            })(err);
            // stop pipe
            this.emit('end');
        }}))
        .pipe(sass())
        .pipe(autoprefixer(autoprefixerOptions))
        .pipe(gulp.dest('./'))
        .pipe(browserSync.stream());
});

gulp.task('watch', function () {
    gulp.watch(
        ['sass/**/*.scss', 'blocks/**/*.scss'],
        { ignoreInitial: true },
        gulp.series('sass')
    );

    // Do not watch compiled CSS in the theme root — Sass already injects it
    // via browserSync.stream(), and writing those files races the PHP watcher on Windows.
    gulp.watch(
        [
            './*.php',
            './includes/**/*.{html,php,js}',
            './blocks/**/*.{html,php,js}'
        ],
        { ignoreInitial: true, ignored: ['**/*.css', '**/*.map'] },
        gulp.series('reload')
    );
});

gulp.task('serve', function () {
    // Initialize Browsersync with a PHP server - change proxy URL
    browserSync.init({
      proxy: "http://revitalline-consumer.local/"
  });
});

gulp.task('reload', function (done) {
    browserSync.reload();
    done();
});

gulp.task('default', gulp.series('sass', gulp.parallel('serve', 'watch')));
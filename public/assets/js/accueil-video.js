document.addEventListener('DOMContentLoaded', function () {
    var modal = document.getElementById('modalVideo');
    var video = document.getElementById('videoComplete');
    if (!modal || !video) {
        return;
    }

    modal.addEventListener('shown.bs.modal', function () {
        video.currentTime = 0;
        var lecture = video.play();
        if (lecture && typeof lecture.catch === 'function') {
            lecture.catch(function () {});
        }
    });

    modal.addEventListener('hide.bs.modal', function () {
        video.pause();
    });
});

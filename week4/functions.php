<?php

// Turns a number into text: 1 -> "1 week", 12 -> "12 weeks"
function formatDuration($weeks) {
    if ($weeks == 1) {
        return "1 week";
    } else {
        return $weeks . " weeks";
    }
}

// array_map: change every course into one line of text
function getCourseSummaries($courses) {
    return array_map(function ($course) {
        return $course["Title"] . " (" . formatDuration($course["Length"]) . ")";
    }, $courses);
}

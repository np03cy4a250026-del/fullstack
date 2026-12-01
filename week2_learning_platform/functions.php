<?php

// Turns a number into text: 1 -> "1 week", 12 -> "12 weeks"
function formatDuration($weeks) {
    if ($weeks == 1) {
        return "1 week";
    } else {
        return $weeks . " weeks";
    }
}

// array_filter: keep only the courses that match the level
function getCoursesByLevel($courses, $level) {
    return array_filter($courses, function ($course) use ($level) {
        return $course["category"]["Level"] == $level;
    });
}

// array_map: change every course into one line of text
function getCourseSummaries($courses) {
    return array_map(function ($course) {
        return $course["title"] . " (" . formatDuration($course["category"]["Length"]) . ")";
    }, $courses);
}

// array_reduce: add all the lengths into one number
function getTotalWeeks($courses) {
    return array_reduce($courses, function ($total, $course) {
        return $total + $course["category"]["Length"];
    }, 0);
}
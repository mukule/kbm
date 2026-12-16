<?php

// Board layouts are worked out by App\Libraries\CutOptimizer, through
// optimizeBoardUsage() in board_usage_helper.php.

function calculateJobWastage($jobId)
{
    $optimizations = getJobOptimizations($jobId);

    $totalBoards = 0;
    $totalWastage = 0;

    foreach ($optimizations as $boards) {

        foreach ($boards as $board) {
            $totalBoards++;
            $totalWastage += $board['percentage_wastage'];
        }

    }

    return $totalBoards > 0
        ? round($totalWastage / $totalBoards, 2)
        : 0;
}


function getJobOptimizations($jobId)
{
    $optimizeModel = new \App\Models\OptimizeModel();

    $boards = $optimizeModel
        ->select('board_name')
        ->where('job_id', $jobId)
        ->groupBy('board_name')
        ->findAll();

    $results = [];

    foreach ($boards as $board) {
        $results[$board['board_name']] = optimizeBoardUsage($jobId, $board['board_name']);
    }

    return $results;
}
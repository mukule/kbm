<?php

use App\Models\OptimizeModel;
use App\Models\EdgingModel;
use App\Models\ProjectModel;

if (!function_exists('getCuttingList')) {
    function getCuttingList($jobId, $boardName)
    {
        $optimizeModel = new OptimizeModel();
        $edgingModel   = new EdgingModel();
        $projectModel  = new ProjectModel();

        $cuttingList = $optimizeModel
            ->where('job_id', $jobId)
            ->where('board_name', $boardName)
            ->findAll();

        foreach ($cuttingList as &$item) {
            // 1️⃣ Edging info
            $edgingName = '0';
            if (!empty($item['edging_id'])) {
                $edging = $edgingModel->find($item['edging_id']);
                $edgingName = $edging ? $edging['name'] : '0';
            }

            $appliedEdges = [];
            if (!empty($item['edging_length1'])) $appliedEdges[] = 'Length 1';
            if (!empty($item['edging_length2'])) $appliedEdges[] = 'Length 2';
            if (!empty($item['edging_width1']))  $appliedEdges[] = 'Width 1';
            if (!empty($item['edging_width2']))  $appliedEdges[] = 'Width 2';

            $item['edging_name']    = $edgingName;
            $item['applied_edges']  = !empty($appliedEdges) ? implode(', ', $appliedEdges) : '0';

            // 2️⃣ Project label — updated to always provide a string
            if (!empty($item['project_id'])) {
                $project = $projectModel->find($item['project_id']);
                $projectLabel = !empty($project['label']) ? $project['label'] : 'Unknown';
                $item['project_label'] = $projectLabel;

                // Log project info
                log_message('info', "CuttingList Item: project_id={$item['project_id']}, project_name=" . ($project['name'] ?? 'Unknown') . ", project_label={$projectLabel}");
            } else {
                $item['project_label'] = 'Unknown';

                log_message('info', "CuttingList Item: project_id=NULL, project_name=NULL, project_label=Unknown");
            }
        }
        unset($item);

        return $cuttingList;
    }
}
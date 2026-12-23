<?php

declare(strict_types=1);

namespace App\Automation;

use DateTimeImmutable;
use InvalidArgumentException;

final class Tree
{
    public static function parse(string $json, array $campaigns): array
    {
        $nodes = json_decode($json, true, 32);
        if (!$nodes || !is_array($nodes)) throw new InvalidArgumentException('Add a step to your automation.');
        $count = 0;
        self::validate($nodes, $campaigns, $count, 0);
        return $nodes;
    }

    private static function validate(array $nodes, array $campaigns, int &$count, int $depth): void
    {
        if (!array_is_list($nodes) || $depth > 8) throw new InvalidArgumentException('Use at most eight levels of decisions.');
        foreach ($nodes as $node) {
            if (++$count > 100) throw new InvalidArgumentException('Use at most 100 steps.');
            if (!is_array($node)) throw new InvalidArgumentException('Invalid automation step.');
            $condition = $node['condition'] ?? '';
            $type = $node['type'] ?? '';
            $tagged = in_array($condition, ['tag_added','tag_removed'], true);
            $fields = match ($type) {
                'send' => ['campaign_id'],
                'wait' => ['minutes'],
                'until' => ['at'],
                'if' => $tagged ? ['condition','yes','no','tag_id'] : ['condition','yes','no'],
                'add_tag','remove_tag' => ['tag_id'],
                'notify' => ['text'],
                'approval','stop' => [],
                'assign' => ['user_id'],
                default => throw new InvalidArgumentException('Unknown automation step.'),
            };
            $optional = $type === 'wait' ? ['working_days'] : [];
            if (array_diff(array_keys($node), ['type',...$fields,...$optional]) || array_diff($fields,array_keys($node))) {
                throw new InvalidArgumentException('Review the settings for each step.');
            }
            if ($type === 'send' && !in_array($node['campaign_id'], $campaigns, true)) {
                throw new InvalidArgumentException('Select an email campaign in this workspace for each send step.');
            }
            if ($type === 'wait' && (!is_int($node['minutes']) || $node['minutes'] < 1 || $node['minutes'] > 525600)) {
                throw new InvalidArgumentException('Wait between one minute and 365 days.');
            }
            if ($type === 'wait' && isset($node['working_days']) && !is_bool($node['working_days'])) {
                throw new InvalidArgumentException('Choose whether the wait uses working days.');
            }
            if ($type === 'assign' && (!is_int($node['user_id']) || $node['user_id'] < 1)) {
                throw new InvalidArgumentException('Choose a team member for assignment.');
            }
            if ($type === 'until' && (!is_string($node['at']) || !preg_match('/^\d{4}-\d\d-\d\dT\d\d:\d\d$/D',$node['at'])
                || !($date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$node['at'],new \DateTimeZone('UTC')))
                || $date->format('Y-m-d\TH:i') !== $node['at'])) {
                throw new InvalidArgumentException('Choose a valid UTC date and time.');
            }
            if ($type === 'notify' && (!is_string($node['text']) || !trim($node['text']) || mb_strlen($node['text']) > 240)) {
                throw new InvalidArgumentException('Enter a notification of up to 240 characters.');
            }
            if (in_array('tag_id', $fields, true)) {
                $tag = $node['tag_id'];
                if (!is_string($tag) || !trim($tag) || $tag !== trim($tag) || str_contains($tag, ',') || mb_strlen($tag)>100 ||
                    in_array(mb_strtolower($tag), ['qualified','unqualified','cold outreach','newsletter'],true)) {
                    throw new InvalidArgumentException('Enter a custom lead tag. Subscription and qualification labels are managed in Leads.');
                }
            }
            if ($type === 'if') {
                if (!in_array($condition,['replied','opened','clicked','signup','purchase','visited','unsubscribed','complaint','tag_added','tag_removed','listed','eligible'],true)
                    || !is_array($node['yes']) || !is_array($node['no'])) throw new InvalidArgumentException('Choose a valid condition and two branches.');
                foreach (['yes','no'] as $path) self::validate($node[$path],$campaigns,$count,$depth+1);
            }
        }
    }

    public static function advance(array $queue, bool $yes): array
    {
        $decision = array_shift($queue);
        return [...$decision[$yes ? 'yes' : 'no'], ...$queue];
    }
}

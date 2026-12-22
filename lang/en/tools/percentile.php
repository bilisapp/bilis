<?php

return [
    'title' => 'Percentile calculator: p50, p95 and p99',
    'description' => 'Calculate p50, p90, p95 and p99 from histogram bucket bounds and counts, see the interpolation error, and what the open last bucket hides.',
    'heading' => 'Percentile calculator for histograms',
    'answer' => 'A histogram stores how many values fell into each bucket, not the values themselves, so its p50, p90, p95 and p99 are estimates. Paste the bucket bounds and counts to get them: the calculator finds the bucket holding each rank and interpolates inside it, the way Prometheus does.',

    'fields' => [
        'bounds' => ['label' => 'Bucket bounds', 'hint' => 'Upper bounds in ascending order, in any unit. Separate them with commas or spaces.'],
        'counts' => ['label' => 'Bucket counts', 'hint' => 'One count per bucket, not cumulative, plus a last one for everything above the highest bound.'],
    ],
    'submit' => 'Calculate',

    'result' => [
        'open' => 'In the open bucket: the true value is above :lower, and the histogram cannot say how far.',
        'open_low' => 'In the first bucket: the true value is :upper or below, and nothing says how far.',
        'between' => 'The true value is above :lower and at most :upper.',
        'observations' => '{1} :formatted observation in :buckets buckets.|[2,*] :formatted observations in :buckets buckets.',
        'bucket' => 'Bucket',
        'count' => 'Count',
        'cumulative' => 'Cumulative',
        'above' => 'above :lower',
        'up_to' => 'up to :upper',
        'range' => ':lower to :upper',
    ],

    'errors' => [
        'number' => 'One of the values is not a number we can use. Enter plain numbers separated by commas or spaces, with a point for decimals.',
        'empty' => 'Enter at least one bucket bound.',
        'too_many' => 'That is more than :limit bounds. Merge neighbouring buckets first.',
        'order' => 'The bounds must be in ascending order, each one larger than the last.',
        'lengths' => 'The two lists do not line up. :bounds bounds make :expected buckets, because the last one holds everything above the highest bound, and there are :counts counts.',
        'negative' => 'A bucket cannot hold a negative count.',
        'no_observations' => 'Every bucket is empty, so there is no percentile to read.',
    ],

    'explainer' => [
        ['h2' => 'How a percentile is read off a histogram'],
        ['p' => 'The p95 is the value that 95% of observations are at or below. With 1,000 observations that is the 950th. A histogram does not keep the 950th value, only which bucket it is in, so the calculator adds up the counts until it reaches that rank and assumes the values inside the bucket are spread evenly.'],
        ['code' => 'formula'],
        ['p' => 'In the default example the p50 is rank 500. The first bucket holds ranks 1 to 600 and runs from 0 to 100, so the estimate is 100 × 500 / 600 = 83.3.'],
        ['h2' => 'How wrong the estimate can be'],
        ['p' => 'As wrong as the bucket is wide. If the p90 falls in a bucket from 250 to 500, the true value can be anywhere in that range, whatever number is printed. The estimate is exact only when the percentile lands on a bound. To make a number you alert on trustworthy, put a bucket bound at the threshold itself.'],
        ['h2' => 'The open last bucket'],
        ['p' => 'The last bucket has no upper bound, so there is nothing to interpolate towards. This calculator, like Prometheus\' <a href="https://prometheus.io/docs/prometheus/latest/querying/functions/#histogram_quantile"><code>histogram_quantile</code></a>, returns the highest bound instead. A p99 that sits on your highest bound and never moves means the slowest requests are beyond the histogram: add larger buckets.'],
        ['h2' => 'Prometheus buckets are cumulative'],
        ['p' => 'A Prometheus <code>_bucket</code> series counts everything up to its <code>le</code> label, so <code>600, 850, 950, 990, 1000</code> has to become <code>600, 250, 100, 40, 10</code> first: subtract the previous count from each. OpenTelemetry\'s <code>bucketCounts</code> are already one count per bucket and can be pasted as they are.'],
        ['h2' => 'Percentiles in Bilis'],
        ['p' => '<a href=":home">Bilis</a> draws p50, p95 and p99 of any OpenTelemetry histogram with the code this page runs, so the two agree. It adds the buckets of every series up first and reads the percentile afterwards. See <a href=":metrics">sending metrics</a>.'],
    ],

    'faq' => [
        ['q' => 'How do you calculate p95 from histogram buckets?', 'a' => 'Multiply the total count by 0.95 to get a rank, then add up the bucket counts until you reach it. The p95 lies in that bucket. Estimate it by linear interpolation: lower bound + bucket width × (rank − count before the bucket) ÷ count in the bucket.'],
        ['q' => 'Why is my p99 always the same number?', 'a' => 'It is probably the highest bucket bound. When the p99 falls in the open bucket above that bound, the histogram has no upper limit to interpolate to, so tools such as Prometheus return the bound itself. Add larger buckets until fewer than 1% of values land above the last one.'],
        ['q' => 'Can I average percentiles from several servers?', 'a' => 'No. The average of two p95 values is not the p95 of the combined traffic, because it ignores how many requests each server handled and how they were spread. Add the bucket counts of the histograms together, bucket by bucket, and read the percentile from the sum.'],
        ['q' => 'What is the difference between p50, p95 and p99?', 'a' => 'p50 is the median: half of the values are at or below it. p95 leaves out the slowest 5% and p99 the slowest 1%. For latency, p50 describes a typical request, while p95 and p99 describe the slow ones that averages hide.'],
        ['q' => 'How accurate is a percentile from a histogram?', 'a' => 'It is as accurate as the bucket it falls in is narrow. The true value is somewhere between that bucket\'s bounds, and the interpolated number assumes an even spread that real latencies rarely have. Narrow buckets around the values you care about reduce the error.'],
    ],
];

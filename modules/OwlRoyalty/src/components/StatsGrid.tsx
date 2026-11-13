import React from 'react';

interface StatItem {
  label: string;
  value: string | number;
  icon?: React.ReactNode;
  color?: 'blue' | 'green' | 'purple' | 'amber' | 'red' | 'gray';
  trend?: {
    value: number;
    label: string;
    positive?: boolean;
  };
  className?: string;
}

interface StatsGridProps {
  stats: StatItem[];
  columns?: 2 | 3 | 4;
  className?: string;
}

export function StatsGrid({ stats, columns = 4, className = '' }: StatsGridProps) {
  const colorClasses = {
    blue: 'bg-blue-50 text-blue-600',
    green: 'bg-green-50 text-green-600',
    purple: 'bg-purple-50 text-purple-600',
    amber: 'bg-amber-50 text-amber-600',
    red: 'bg-red-50 text-red-600',
    gray: 'bg-gray-50 text-gray-600',
  };

  const gridCols = {
    2: 'grid-cols-1 md:grid-cols-2',
    3: 'grid-cols-1 md:grid-cols-2 lg:grid-cols-3',
    4: 'grid-cols-1 md:grid-cols-2 lg:grid-cols-4',
  };

  return (
    <div className={`grid gap-4 ${gridCols[columns]} ${className}`}>
      {stats.map((stat, index) => (
        <div key={index} className={`bg-white rounded-xl border border-gray-200 p-6 ${stat.className || ''}`}>
          <div className="flex items-center justify-between">
            <div>
              <p className="text-sm font-medium text-gray-500">{stat.label}</p>
              <p className="text-2xl font-bold text-gray-900 mt-1">{stat.value}</p>
              {stat.trend && (
                <div className="flex items-center gap-1 mt-2">
                  <span className={`text-sm font-medium ${stat.trend.positive ? 'text-green-600' : 'text-red-600'}`}>
                    {stat.trend.positive ? '+' : ''}{stat.trend.value}%
                  </span>
                  <span className="text-sm text-gray-500">{stat.trend.label}</span>
                </div>
              )}
            </div>
            {stat.icon && (
              <div className={`p-3 rounded-xl ${colorClasses[stat.color || 'blue']}`}>
                {stat.icon}
              </div>
            )}
          </div>
        </div>
      ))}
    </div>
  );
}
import React from 'react';
import { Plus } from 'lucide-react';
import { StoryCategory } from '../types';

interface StoriesBarProps {
  stories: StoryCategory[];
  activeFilter: string;
  onSelectCategory: (filterKey: string) => void;
  onCreatePostClick: () => void;
}

export const StoriesBar: React.FC<StoriesBarProps> = ({
  stories,
  activeFilter,
  onSelectCategory,
  onCreatePostClick,
}) => {
  return (
    <div className="bg-white border-b border-gray-100 py-3 px-3 overflow-x-auto scrollbar-none flex items-center space-x-3.5">
      {stories.map((story) => {
        if (story.isAddButton) {
          return (
            <div
              key={story.id}
              onClick={onCreatePostClick}
              className="flex flex-col items-center flex-shrink-0 cursor-pointer group"
              id="story-add-post"
            >
              <div className="relative w-15 h-15 rounded-full p-0.5 bg-gradient-to-tr from-rose-500 via-purple-500 to-amber-400 group-hover:scale-105 transition-transform">
                <div className="w-full h-full rounded-full bg-white p-0.5 relative">
                  <img
                    src={story.imageUrl}
                    alt={story.title}
                    className="w-full h-full rounded-full object-cover"
                  />
                  <div className="absolute bottom-0 right-0 bg-blue-600 text-white p-1 rounded-full border-2 border-white shadow-xs">
                    <Plus className="w-3.5 h-3.5 stroke-[3]" />
                  </div>
                </div>
              </div>
              <span className="text-[11px] font-medium text-gray-700 mt-1 truncate max-w-[68px] text-center">
                {story.title}
              </span>
            </div>
          );
        }

        const isSelected = activeFilter === story.filterKey;

        return (
          <div
            key={story.id}
            onClick={() => onSelectCategory(story.filterKey)}
            className="flex flex-col items-center flex-shrink-0 cursor-pointer group"
            id={`story-cat-${story.id}`}
          >
            <div
              className={`w-15 h-15 rounded-full p-0.5 ${
                isSelected
                  ? 'bg-blue-600 ring-2 ring-blue-500 ring-offset-1'
                  : 'bg-gradient-to-tr from-amber-400 via-rose-500 to-purple-600'
              } group-hover:scale-105 transition-transform`}
            >
              <div className="w-full h-full rounded-full bg-white p-0.5">
                <img
                  src={story.imageUrl}
                  alt={story.title}
                  className="w-full h-full rounded-full object-cover"
                />
              </div>
            </div>
            <span
              className={`text-[11px] font-medium mt-1 truncate max-w-[68px] text-center ${
                isSelected ? 'text-blue-600 font-bold' : 'text-gray-700'
              }`}
            >
              {story.title}
            </span>
          </div>
        );
      })}
    </div>
  );
};

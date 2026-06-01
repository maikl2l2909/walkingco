import React from 'react';
import PropTypes from 'prop-types';
import {Button, Card, DataTable, Subheading} from "@shopify/polaris";
import {isUserHasPermission, isUserHasRole} from "../../../utils";
import {PERMISSIONS, ROLES} from "../../../constants";

const CustomerRewards = ({rewardPoints, notes, handlePopup}) => {
  const hideElement = () => {
    if (isUserHasRole(ROLES.admin)) {
      return false;
    }

    return isUserHasPermission(PERMISSIONS.rewardProgram) && !isUserHasPermission(PERMISSIONS.editPoints);
  };

  const rewardChangesHistory = notes.length ? (<DataTable
    showTotalsInFooter
    columnContentTypes={['text', 'text', 'text']}
    headings={[
      'Points',
      'Note',
      'Created_at',
    ]}
    rows={notes.map(note => {
      return [
        note.points,
        note.note,
        note.created_at,
      ]
    })}
  />) : null;

  return (
    <Card title="Customer Rewards">
      <Card.Section >
        <DataTable
          showTotalsInFooter
          columnContentTypes={['text', 'text', 'text', 'text', 'text', 'text']}
          headings={[
            'Lifetime',
            'Pending',
            'Current',
            'Next reward level',
            '',
            '',
          ]}
          rows={[[
            `${rewardPoints.points_available} pts`,
            `${rewardPoints.points_pending} pts`,
            `${parseInt(rewardPoints.points_available % 500)} pts`,
            `${parseInt(rewardPoints.points_available % 1500) >= 1000 ? '$140' : '$20'}`,
            hideElement() ? '' : <Button plain onClick={() => handlePopup('removeRewards')}>Remove</Button>,
            hideElement() ? '' : <Button plain onClick={() => handlePopup('addRewards')}>Add</Button>
          ]]}
          totalsName={{
            singular: 'Total net sales',
            plural: 'Total net sales',
          }}
        />

        <br/>
        {notes.length ? <Subheading>Reward Points Adjustment history</Subheading> : null}
        {rewardChangesHistory}
      </Card.Section>
    </Card>
  );
};

CustomerRewards.propTypes = {
  rewardPoints: PropTypes.object.isRequired,
  handlePopup: PropTypes.func.isRequired,
  notes: PropTypes.array,
};
CustomerRewards.defaultProps = {
  rewardPoints: {
    points_available: 0,
    points_pending: 0,
  },
  notes: [],
};

export default CustomerRewards;